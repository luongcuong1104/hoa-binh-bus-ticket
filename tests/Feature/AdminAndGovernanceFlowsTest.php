<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\PaymentTransaction;
use App\Models\Route;
use App\Models\SeatTemplate;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAndGovernanceFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, ?string $username = null, bool $verified = true): User
    {
        $user = User::create([
            'username' => $username,
            'full_name' => match ($role) {
                'admin' => 'Quản trị viên',
                'staff' => 'Nhân viên Quầy',
                default => 'Khách Hàng',
            },
            'email' => $email,
            'phone' => '09' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'password' => Hash::make('Password123!'),
        ]);
        $user->role = $role;
        $user->status = 1;
        $user->email_verified_at = $verified ? now() : null;
        $user->save();

        return $user;
    }

    private function makeRoute(): Route
    {
        return Route::create([
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Mỹ Đình (Hà Nội)',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 100000,
            'status' => 1,
        ]);
    }

    private function makeTripWithSeats(array $seatCodes, ?Route $route = null, ?Vehicle $vehicle = null, ?Carbon $departure = null, float $price = 100000): array
    {
        $route = $route ?? $this->makeRoute();
        $vehicle = $vehicle ?? Vehicle::create([
            'license_plate' => '28B-' . random_int(100, 999) . '.' . random_int(10, 99),
            'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
            'total_seats' => 15,
            'floors' => 1,
            'status' => 1,
        ]);

        $dep = $departure ?? now()->addHours(4);
        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $dep,
            'arrival_time' => $dep->copy()->addMinutes(90),
            'ticket_price' => $price,
            'status' => 'open',
        ]);

        $seats = [];
        foreach ($seatCodes as $code) {
            $seats[$code] = TripSeat::create([
                'trip_id' => $trip->id,
                'seat_code' => $code,
                'floor' => 1,
                'status' => 'available',
            ]);
        }

        return [$trip, $seats, $route, $vehicle];
    }

    public function test_kt18_cancel_two_tickets_sequentially_on_paid_booking(): void
    {
        $customer = $this->makeUser('customer', 'kt18@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['1', '2']);

        $booking = Booking::create([
            'booking_code' => 'HB-KT18001',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách KT18',
            'passenger_phone' => '0912345678',
            'total_amount' => 200000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);
        $seats['1']->update(['status' => 'booked']);
        $seats['2']->update(['status' => 'booked']);

        $t1 = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['1']->id, 'ticket_code' => 'TK-KT1801', 'price' => 100000, 'status' => 'paid']);
        $t2 = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['2']->id, 'ticket_code' => 'TK-KT1802', 'price' => 100000, 'status' => 'paid']);

        // Hủy vé đầu -> đơn vẫn paid, ghế 1 available, ghế 2 vẫn booked
        $this->actingAs($customer)->post(route('booking.cancel', $booking->id), ['ticket_id' => $t1->id])
            ->assertSessionHas('success');
        $this->assertEquals('cancelled', $t1->fresh()->status);
        $this->assertEquals('paid', $booking->fresh()->payment_status);
        $this->assertEquals('available', $seats['1']->fresh()->status);
        $this->assertEquals('booked', $seats['2']->fresh()->status);

        // Hủy vé cuối -> đơn chuyển cancelled, ghế 2 available
        $this->actingAs($customer)->post(route('booking.cancel', $booking->id), ['ticket_id' => $t2->id])
            ->assertSessionHas('success');
        $this->assertEquals('cancelled', $t2->fresh()->status);
        $this->assertEquals('cancelled', $booking->fresh()->payment_status);
        $this->assertEquals('available', $seats['2']->fresh()->status);
    }

    public function test_kt19_approve_pending_cancellation_request(): void
    {
        $admin = $this->makeUser('admin', 'kt19_admin@example.com', 'admin19');
        $customer = $this->makeUser('customer', 'kt19_cust@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['1']);

        $booking = Booking::create([
            'booking_code' => 'HB-KT19001',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách KT19',
            'passenger_phone' => '0912345678',
            'total_amount' => 100000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);
        $seats['1']->update(['status' => 'booked']);
        $ticket = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['1']->id, 'ticket_code' => 'TK-KT1901', 'price' => 100000, 'status' => 'paid']);
        PaymentTransaction::create([
            'booking_id' => $booking->id,
            'gateway' => 'vnpay',
            'txn_ref' => $booking->booking_code,
            'amount' => 100000,
            'response_code' => '00',
            'status' => 'success',
        ]);
        $req = CancellationRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'reason' => 'Lỡ chuyến',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.cancellation_requests.approve', $req->id), [
            'refund_method' => 'bank_transfer',
            'refund_amount' => 100000,
            'admin_note' => 'Đã hoàn tiền chuyển khoản',
        ])->assertSessionHas('success');

        $this->assertEquals('approved', $req->fresh()->status);
        $this->assertEquals('cancelled', $booking->fresh()->payment_status);
        $this->assertEquals('cancelled', $ticket->fresh()->status);
        $this->assertEquals('available', $seats['1']->fresh()->status);
        $this->assertEquals(1, PaymentTransaction::where('booking_id', $booking->id)->where('status', 'refunded')->count());
    }

    public function test_kt20_customer_cannot_open_other_customers_booking(): void
    {
        $owner = $this->makeUser('customer', 'kt20_owner@example.com');
        $intruder = $this->makeUser('customer', 'kt20_intruder@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['1']);

        $booking = Booking::create([
            'booking_code' => 'HB-KT20001',
            'user_id' => $owner->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Hành Khách Bí Mật',
            'passenger_phone' => '0909999888',
            'total_amount' => 100000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);

        $res = $this->actingAs($intruder)->get(route('booking.ticket', $booking->booking_code));
        $res->assertForbidden();
        $res->assertDontSee('Hành Khách Bí Mật');
    }

    public function test_kt21_staff_forbidden_from_approve_cancel_and_edit_vehicle_but_can_view_and_sell(): void
    {
        $staff = $this->makeUser('staff', 'kt21_staff@example.com', 'staff21');
        $customer = $this->makeUser('customer', 'kt21_cust@example.com');
        [$trip, $seats, $route, $vehicle] = $this->makeTripWithSeats(['1']);

        $booking = Booking::create([
            'booking_code' => 'HB-KT21001',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách KT21',
            'passenger_phone' => '0912345678',
            'total_amount' => 100000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);
        $req = CancellationRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'reason' => 'Đổi kế hoạch',
            'status' => 'pending',
        ]);

        // Bị từ chối duyệt hủy và sửa xe
        $this->actingAs($staff)->post(route('admin.cancellation_requests.approve', $req->id), [
            'refund_method' => 'cash_counter',
            'refund_amount' => 100000,
        ])->assertForbidden();
        $this->assertEquals('pending', $req->fresh()->status);

        $this->actingAs($staff)->put(route('admin.operators.update', $vehicle->id), [
            'license_plate' => '28B-999.99',
            'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
            'status' => 1,
        ])->assertForbidden();
        $this->assertNotEquals('28B-999.99', $vehicle->fresh()->license_plate);

        // Vẫn cho xem xe, bán vé tại quầy và quản lý vé
        $this->actingAs($staff)->get(route('admin.operators'))->assertOk();
        $this->actingAs($staff)->get(route('admin.counter.index'))->assertOk();
        $this->actingAs($staff)->get(route('admin.tickets.index'))->assertOk();
    }

    public function test_kt22_reject_overlapping_trip_schedule_for_same_vehicle(): void
    {
        $admin = $this->makeUser('admin', 'kt22_admin@example.com', 'admin22');
        $dep = now()->addDays(2)->setTime(8, 0);
        [$trip, $seats, $route, $vehicle] = $this->makeTripWithSeats(['1'], null, null, $dep);
        $beforeTrips = Trip::count();
        $beforeSeats = TripSeat::count();

        // Tạo chuyến chồng giờ 08:30 cùng ngày, cùng xe
        $res = $this->actingAs($admin)->post(route('admin.trips.store'), [
            'schedule_mode' => 'single',
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'single_date' => $dep->format('Y-m-d'),
            'single_clock' => '08:30',
            'single_arrival_clock' => '10:00',
            'ticket_price' => 100000,
            'status' => 'open',
        ]);

        $res->assertSessionHas('error');
        $this->assertEquals($beforeTrips, Trip::count());
        $this->assertEquals($beforeSeats, TripSeat::count());
    }

    public function test_kt23_create_29_seat_vehicle_and_trip_seats(): void
    {
        $admin = $this->makeUser('admin', 'kt23_admin@example.com', 'admin23');
        $route = $this->makeRoute();

        $this->actingAs($admin)->post(route('admin.operators.store'), [
            'license_plate' => '28B-290.29',
            'vehicle_type' => 'Xe ghế ngồi 29 chỗ',
            'status' => 1,
        ])->assertSessionHas('success');

        $vehicle = Vehicle::where('license_plate', '28B-290.29')->firstOrFail();
        // 28 ghế khách (1..28) + 1 ghế tài xế = xe 29 chỗ
        $this->assertEquals(28, $vehicle->total_seats);
        $this->assertEquals(28, SeatTemplate::where('vehicle_id', $vehicle->id)->count());

        $depDate = now()->addDays(3)->format('Y-m-d');
        $this->actingAs($admin)->post(route('admin.trips.store'), [
            'schedule_mode' => 'single',
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'single_date' => $depDate,
            'single_clock' => '07:30',
            'single_arrival_clock' => '09:00',
            'ticket_price' => 100000,
            'status' => 'open',
        ])->assertSessionHas('success');

        $trip = Trip::where('vehicle_id', $vehicle->id)->firstOrFail();
        $this->assertEquals(28, TripSeat::where('trip_id', $trip->id)->where('status', 'available')->count());
    }

    public function test_kt24_prevent_deleting_route_or_vehicle_with_existing_trips(): void
    {
        $admin = $this->makeUser('admin', 'kt24_admin@example.com', 'admin24');
        [$trip, $seats, $route, $vehicle] = $this->makeTripWithSeats(['1']);

        $this->actingAs($admin)->delete(route('admin.routes.destroy', $route->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('routes', ['id' => $route->id]);

        $this->actingAs($admin)->delete(route('admin.operators.destroy', $vehicle->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id]);
        $this->assertDatabaseHas('trips', ['id' => $trip->id]);
    }

    public function test_kt25_lock_and_unlock_staff_account_and_test_login(): void
    {
        $admin = $this->makeUser('admin', 'kt25_admin@example.com', 'admin25');
        $staff = $this->makeUser('staff', 'kt25_staff@example.com', 'staff25');

        // Khóa tài khoản staff -> status = 0
        $this->actingAs($admin)->post(route('admin.employees.toggle-active', $staff->id))
            ->assertSessionHas('success');
        $this->assertEquals(0, (int) $staff->fresh()->status);

        // Đăng nhập khi bị khóa -> thất bại
        $this->post('/logout');
        $this->post(route('admin.login.submit'), [
            'username' => 'staff25',
            'password' => 'Password123!',
        ])->assertSessionHasErrors();
        $this->assertGuest();

        // Mở khóa -> status = 1
        $this->actingAs($admin)->post(route('admin.employees.toggle-active', $staff->id))
            ->assertSessionHas('success');
        $this->assertEquals(1, (int) $staff->fresh()->status);

        // Đăng nhập lại -> thành công
        $this->post('/logout');
        $this->post(route('admin.login.submit'), [
            'username' => 'staff25',
            'password' => 'Password123!',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($staff->fresh());
    }

    public function test_kt26_dashboard_revenue_and_chart_exclude_cancelled_ticket(): void
    {
        $admin = $this->makeUser('admin', 'kt26_admin@example.com', 'admin26');
        $customer = $this->makeUser('customer', 'kt26_cust@example.com');
        $dep = now()->startOfMonth()->addDays(2)->setTime(9, 0);
        [$trip, $seats] = $this->makeTripWithSeats(['1', '2', '3'], null, null, $dep, 100000);

        $booking = Booking::create([
            'booking_code' => 'HB-KT26001',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách KT26',
            'passenger_phone' => '0912345678',
            'total_amount' => 300000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);
        Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['1']->id, 'ticket_code' => 'TK-KT2601', 'price' => 100000, 'status' => 'paid']);
        Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['2']->id, 'ticket_code' => 'TK-KT2602', 'price' => 100000, 'status' => 'paid']);
        Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['3']->id, 'ticket_code' => 'TK-KT2603', 'price' => 100000, 'status' => 'cancelled']);

        $res = $this->actingAs($admin)->get(route('admin.dashboard', [
            'period_type' => 'month',
            'month' => $dep->format('Y-m'),
        ]));

        $res->assertOk();
        $res->assertViewHas('totalTicketsSold', 2);
        $res->assertViewHas('totalPeriodRevenue', 200000.0);
        $chartData = $res->viewData('chartData');
        $this->assertEquals(200000.0, array_sum($chartData));
    }

    public function test_kt27_guest_can_view_trip_and_map_but_must_login_and_verify_email_to_book(): void
    {
        [$trip, $seats] = $this->makeTripWithSeats(['1']);

        // Khách chưa đăng nhập vẫn xem được tìm chuyến và chi tiết sơ đồ ghế + bản đồ
        $this->get(route('trips.search'))->assertOk();
        $this->get(route('trips.show', $trip->id))->assertOk();

        // Chưa đăng nhập vào checkout -> chuyển hướng login
        $this->get(route('booking.checkout', ['trip_id' => $trip->id, 'seats' => '1']))
            ->assertRedirect(route('login'));

        // Đã đăng nhập nhưng chưa xác minh email -> chuyển hướng xác minh email
        $unverified = $this->makeUser('customer', 'kt27_unverified@example.com', null, false);
        $this->actingAs($unverified)
            ->get(route('booking.checkout', ['trip_id' => $trip->id, 'seats' => '1']))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_admin_and_staff_can_update_counter_booking_passenger_only(): void
    {
        $admin = $this->makeUser('admin', 'admin_upd@example.com', 'adminupd');
        $staff = $this->makeUser('staff', 'staff_upd@example.com', 'staffupd');
        $customer = $this->makeUser('customer', 'cust_upd@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['1', '2']);

        $counterBooking = Booking::create([
            'booking_code' => 'HB-CNT99',
            'user_id' => $staff->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Nguyễn Văn Sai',
            'passenger_phone' => '0911111111',
            'total_amount' => 100000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'booked_by' => 'staff',
        ]);
        Ticket::create(['booking_id' => $counterBooking->id, 'trip_seat_id' => $seats['1']->id, 'ticket_code' => 'TK-CNT99', 'price' => 100000, 'status' => 'paid']);

        $onlineBooking = Booking::create([
            'booking_code' => 'HB-ONL99',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách Online',
            'passenger_phone' => '0922222222',
            'total_amount' => 100000,
            'payment_method' => 'online',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);
        Ticket::create(['booking_id' => $onlineBooking->id, 'trip_seat_id' => $seats['2']->id, 'ticket_code' => 'TK-ONL99', 'price' => 100000, 'status' => 'paid']);

        // Staff cập nhật thông tin vé tại quầy -> thành công
        $this->actingAs($staff)
            ->patch(route('admin.tickets.passenger.update', $counterBooking->id), [
                'passenger_name' => 'Nguyễn Văn Đúng',
                'passenger_phone' => '0988777666',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $counterBooking->refresh();
        $this->assertSame('Nguyễn Văn Đúng', $counterBooking->passenger_name);
        $this->assertSame('0988777666', $counterBooking->passenger_phone);

        // Admin thử sửa đơn đặt online -> bị từ chối, giữ nguyên dữ liệu cũ
        $this->actingAs($admin)
            ->patch(route('admin.tickets.passenger.update', $onlineBooking->id), [
                'passenger_name' => 'Bị Chặn',
                'passenger_phone' => '0933333333',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $onlineBooking->refresh();
        $this->assertSame('Khách Online', $onlineBooking->passenger_name);
        $this->assertSame('0922222222', $onlineBooking->passenger_phone);
    }
}
