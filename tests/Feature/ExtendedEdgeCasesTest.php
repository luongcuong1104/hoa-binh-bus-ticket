<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\CancellationRequest;
use App\Models\Route;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExtendedEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, ?string $username = null, bool $verified = true): User
    {
        $user = User::create([
            'username' => $username,
            'full_name' => match ($role) {
                'admin' => 'Quản trị viên',
                'staff' => 'Nhân viên Quầy ' . ($username ?? 'A'),
                default => 'Khách Hàng ' . explode('@', $email)[0],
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

    private function makeRoute(string $origin = 'Bến xe Hòa Bình', string $destination = 'Bến xe Mỹ Đình (Hà Nội)'): Route
    {
        return Route::create([
            'origin' => $origin,
            'destination' => $destination,
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 100000,
            'status' => 1,
        ]);
    }

    private function makeVehicle(?string $plate = null): Vehicle
    {
        return Vehicle::create([
            'license_plate' => $plate ?? ('28B-' . random_int(100, 999) . '.' . random_int(10, 99)),
            'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
            'total_seats' => 15,
            'floors' => 1,
            'status' => 1,
        ]);
    }

    private function makeTripWithSeats(array $seatCodes, ?Route $route = null, ?Vehicle $vehicle = null, ?Carbon $departure = null, string $status = 'open'): array
    {
        $route = $route ?? $this->makeRoute();
        $vehicle = $vehicle ?? $this->makeVehicle();
        $dep = $departure ?? now()->addHours(4);

        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $dep,
            'arrival_time' => $dep->copy()->addMinutes(90),
            'ticket_price' => 100000,
            'status' => $status,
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

    public function test_kt29_hold_expiry_15m_online_vs_120m_counter(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 8, 0, 0));
        try {
            $customer = $this->makeUser('customer', 'kt29@example.com');
            [$trip, $seats] = $this->makeTripWithSeats(['1', '2'], null, null, Carbon::create(2026, 12, 28, 15, 0, 0));

            // Đơn 1: Online (VNPay) -> hạn giữ 15 phút, chuyển tới trang thanh toán
            $resOnline = $this->actingAs($customer)->post(route('booking.store'), [
                'trip_id' => $trip->id,
                'seats' => '1',
                'passenger_name' => 'Khách Online',
                'passenger_phone' => '0911111111',
                'payment_method' => 'online',
            ]);
            $onlineBooking = Booking::where('payment_method', 'online')->firstOrFail();
            $resOnline->assertRedirect(route('booking.payment', $onlineBooking->booking_code));
            $this->assertEquals(15, Carbon::now()->diffInMinutes($onlineBooking->expired_at));

            // Đơn 2: Trả tại quầy -> hạn giữ 120 phút, mở thẳng vé chờ (booking.ticket), không qua VNPay
            $resCounter = $this->actingAs($customer)->post(route('booking.store'), [
                'trip_id' => $trip->id,
                'seats' => '2',
                'passenger_name' => 'Khách Quầy',
                'passenger_phone' => '0922222222',
                'payment_method' => 'counter',
            ]);
            $counterBooking = Booking::where('payment_method', 'counter')->firstOrFail();
            $resCounter->assertRedirect(route('booking.ticket', $counterBooking->booking_code));
            $this->assertEquals(120, Carbon::now()->diffInMinutes($counterBooking->expired_at));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_kt30_empty_date_suggests_max_6_upcoming_open_trips(): void
    {
        $route = $this->makeRoute();
        $vehicle = $this->makeVehicle();
        $emptyDate = now()->addDays(2)->format('Y-m-d');

        // Tạo 8 chuyến open trong các ngày kế tiếp + 1 chuyến cancelled + 1 chuyến đã qua giờ
        for ($i = 3; $i <= 10; $i++) {
            $this->makeTripWithSeats(['1'], $route, $vehicle, now()->addDays($i)->setTime(8, 0), 'open');
        }
        $this->makeTripWithSeats(['1'], $route, $vehicle, now()->addDays(3)->setTime(10, 0), 'cancelled');
        $this->makeTripWithSeats(['1'], $route, $vehicle, now()->subHours(2), 'departed');

        $res = $this->get(route('trips.search', [
            'route_id' => $route->id,
            'date' => $emptyDate,
        ]));

        $res->assertOk();
        $this->assertCount(0, $res->viewData('trips'));
        $suggested = $res->viewData('suggestedTrips');
        $this->assertCount(6, $suggested);
        foreach ($suggested as $t) {
            $this->assertEquals('open', $t->status);
            $this->assertTrue($t->departure_time->greaterThanOrEqualTo(now()));
        }
    }

    public function test_kt31_dialog_opened_at_11m_confirmed_at_9m_blocks_self_cancel(): void
    {
        $customer = $this->makeUser('customer', 'kt31@example.com');
        $dep = Carbon::create(2026, 12, 28, 10, 0, 0);

        // Giả lập lúc còn 11 phút (09:49) vé hợp lệ, nhưng khách bấm xác nhận lúc 09:51 (còn 9 phút)
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 9, 51, 0));
        try {
            [$trip, $seats] = $this->makeTripWithSeats(['1'], null, null, $dep, 'open');
            $booking = Booking::create([
                'booking_code' => 'HB-KT31001',
                'user_id' => $customer->id,
                'trip_id' => $trip->id,
                'passenger_name' => 'Khách KT31',
                'passenger_phone' => '0912345678',
                'total_amount' => 100000,
                'payment_method' => 'vnpay',
                'payment_status' => 'paid',
                'booked_by' => 'customer',
            ]);
            $seats['1']->update(['status' => 'booked']);
            $ticket = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['1']->id, 'ticket_code' => 'TK-KT3101', 'price' => 100000, 'status' => 'paid']);

            $res = $this->actingAs($customer)->post(route('booking.cancel', $booking->id), ['ticket_id' => $ticket->id]);
            $res->assertSessionHas('error');
            $res->assertSessionHas('open_request_cancel_code', $booking->booking_code);
            $this->assertEquals('paid', $booking->fresh()->payment_status);
            $this->assertEquals('paid', $ticket->fresh()->status);
            $this->assertEquals('booked', $seats['1']->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_kt32_reject_cancellation_request_and_block_reapprove(): void
    {
        $admin = $this->makeUser('admin', 'kt32_admin@example.com', 'admin32');
        $customer = $this->makeUser('customer', 'kt32_cust@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['1']);

        $booking = Booking::create([
            'booking_code' => 'HB-KT32001',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách KT32',
            'passenger_phone' => '0912345678',
            'total_amount' => 100000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);
        $seats['1']->update(['status' => 'booked']);
        $ticket = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['1']->id, 'ticket_code' => 'TK-KT3201', 'price' => 100000, 'status' => 'paid']);
        $req = CancellationRequest::create([
            'booking_id' => $booking->id,
            'user_id' => $customer->id,
            'reason' => 'Không kịp ra bến',
            'status' => 'pending',
        ]);

        // Từ chối yêu cầu
        $this->actingAs($admin)->post(route('admin.cancellation_requests.reject', $req->id), [
            'admin_note' => 'Không đủ điều kiện hoàn tiền',
        ])->assertSessionHas('success');

        $this->assertEquals('rejected', $req->fresh()->status);
        $this->assertEquals('paid', $booking->fresh()->payment_status);
        $this->assertEquals('paid', $ticket->fresh()->status);
        $this->assertEquals('booked', $seats['1']->fresh()->status);
        $this->assertTrue(AppNotification::where('user_id', $customer->id)->exists());

        // Thử duyệt lại yêu cầu đã bị từ chối -> bị chặn
        $this->actingAs($admin)->post(route('admin.cancellation_requests.approve', $req->id), [
            'refund_method' => 'cash_counter',
            'refund_amount' => 100000,
        ])->assertSessionHas('warning');
        $this->assertEquals('rejected', $req->fresh()->status);
        $this->assertEquals('paid', $booking->fresh()->payment_status);
    }

    public function test_kt33_reject_non_continuous_station_schedule_for_same_vehicle(): void
    {
        $admin = $this->makeUser('admin', 'kt33_admin@example.com', 'admin33');
        $route1 = $this->makeRoute('Bến xe Hòa Bình', 'Bến xe Mỹ Đình (Hà Nội)');
        $route2 = $this->makeRoute('Bến xe Giáp Bát (Hà Nội)', 'Bến xe Hòa Bình');
        $vehicle = $this->makeVehicle();

        $day = now()->addDays(4)->format('Y-m-d');
        // Chuyến 1: Hòa Bình -> Mỹ Đình (07:00 - 08:30)
        $this->makeTripWithSeats(['1'], $route1, $vehicle, Carbon::parse("{$day} 07:00:00"));

        // Chuyến 2 cùng xe: Giáp Bát -> Hòa Bình (10:00 - 11:30) -> sai bến nối tiếp (Mỹ Đình != Giáp Bát)
        $res = $this->actingAs($admin)->post(route('admin.trips.store'), [
            'schedule_mode' => 'single',
            'route_id' => $route2->id,
            'vehicle_id' => $vehicle->id,
            'single_date' => $day,
            'single_clock' => '10:00',
            'single_arrival_clock' => '11:30',
            'ticket_price' => 100000,
            'status' => 'open',
        ]);

        $res->assertSessionHas('error');
        $this->assertEquals(1, Trip::where('vehicle_id', $vehicle->id)->count());
    }

    public function test_kt34_notification_dedup_and_independent_read_state(): void
    {
        $u1 = $this->makeUser('customer', 'kt34_1@example.com');
        $u2 = $this->makeUser('customer', 'kt34_2@example.com');
        $svc = app(NotificationService::class);

        // Gửi cùng 1 sự kiện 2 lần cho 2 tài khoản
        foreach ([$u1, $u2] as $u) {
            $svc->notifyUser($u->id, 'trip_departing', 'Chuyến xe sắp xuất bến', 'Vui lòng có mặt trước 15 phút.', null, null, 'event-kt34-trip-1');
            $svc->notifyUser($u->id, 'trip_departing', 'Chuyến xe sắp xuất bến', 'Vui lòng có mặt trước 15 phút.', null, null, 'event-kt34-trip-1');
        }

        $this->assertEquals(1, AppNotification::where('user_id', $u1->id)->count());
        $this->assertEquals(1, AppNotification::where('user_id', $u2->id)->count());

        // Đánh dấu đã đọc ở u1 -> không ảnh hưởng u2
        $n1 = AppNotification::where('user_id', $u1->id)->firstOrFail();
        $n2 = AppNotification::where('user_id', $u2->id)->firstOrFail();
        $this->actingAs($u1)->post(route('notifications.read', $n1->id));

        $this->assertNotNull($n1->fresh()->read_at);
        $this->assertNull($n2->fresh()->read_at);
    }

    public function test_kt35_cancelled_or_departed_trip_redirects_to_search(): void
    {
        [$cancelledTrip] = $this->makeTripWithSeats(['1'], null, null, now()->addHours(3), 'cancelled');
        [$departedTrip] = $this->makeTripWithSeats(['1'], null, null, now()->subHour(), 'departed');

        $resCancelled = $this->get(route('trips.show', $cancelledTrip->id));
        $resCancelled->assertRedirect()->assertSessionHas('error');
        $this->assertStringStartsWith(route('trips.search'), $resCancelled->headers->get('Location'));

        $resDeparted = $this->get(route('trips.show', $departedTrip->id));
        $resDeparted->assertRedirect()->assertSessionHas('error');
        $this->assertStringStartsWith(route('trips.search'), $resDeparted->headers->get('Location'));
    }

    public function test_kt36_block_cancelling_used_completed_cancelled_tickets(): void
    {
        $staff = $this->makeUser('staff', 'kt36_staff@example.com', 'staff36');
        $customer = $this->makeUser('customer', 'kt36_cust@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['1', '2', '3']);

        $booking = Booking::create([
            'booking_code' => 'HB-KT36001',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách KT36',
            'passenger_phone' => '0912345678',
            'total_amount' => 300000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);

        $tUsed = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['1']->id, 'ticket_code' => 'TK-KT3601', 'price' => 100000, 'status' => 'used']);
        $tCompleted = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['2']->id, 'ticket_code' => 'TK-KT3602', 'price' => 100000, 'status' => 'completed']);
        $tCancelled = Ticket::create(['booking_id' => $booking->id, 'trip_seat_id' => $seats['3']->id, 'ticket_code' => 'TK-KT3603', 'price' => 100000, 'status' => 'cancelled']);

        foreach ([$tUsed, $tCompleted, $tCancelled] as $tk) {
            $oldStatus = $tk->status;
            $this->actingAs($staff)->post(route('admin.tickets.status', $tk->id), ['status' => 'cancelled'])
                ->assertSessionHas('error');
            $this->assertEquals($oldStatus, $tk->fresh()->status);
        }
    }

    public function test_kt37_search_by_staff_username_matches_booking_and_print(): void
    {
        $staff = $this->makeUser('staff', 'kt37_staff@example.com', 'nvbanve37');
        [$trip, $seats] = $this->makeTripWithSeats(['1']);

        $this->actingAs($staff)->post(route('admin.counter.store'), [
            'trip_id' => $trip->id,
            'seats' => ['1'],
            'passenger_name' => 'Khách KT37',
            'passenger_phone' => '0912345678',
            'payment_method_type' => 'cash',
        ])->assertSessionHas('success');

        $ticket = Ticket::firstOrFail();

        $indexRes = $this->actingAs($staff)->get(route('admin.tickets.index', ['search' => 'nvbanve37']));
        $indexRes->assertOk();
        $indexRes->assertSee($ticket->ticket_code);
        $indexRes->assertSee($staff->full_name);

        $printRes = $this->actingAs($staff)->get(route('admin.tickets.print', $ticket->id));
        $printRes->assertOk();
        $printRes->assertSee($staff->full_name);
    }

    public function test_kt38_unverified_email_blocked_from_booking_and_my_bookings_but_can_browse(): void
    {
        $unverified = $this->makeUser('customer', 'kt38@example.com', null, false);
        [$trip] = $this->makeTripWithSeats(['1']);

        // Vẫn tìm chuyến & xem sơ đồ ghế bình thường
        $this->actingAs($unverified)->get(route('trips.search'))->assertOk();
        $this->actingAs($unverified)->get(route('trips.show', $trip->id))->assertOk();

        // Bị yêu cầu xác minh email khi đặt vé hoặc mở Vé của tôi
        $this->actingAs($unverified)->get(route('booking.checkout', ['trip_id' => $trip->id, 'seats' => '1']))
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($unverified)->get(route('booking.my-bookings'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_kt39_reject_duplicate_license_plate_and_delete_staff_with_transactions(): void
    {
        $admin = $this->makeUser('admin', 'kt39_admin@example.com', 'admin39');
        $staff = $this->makeUser('staff', 'kt39_staff@example.com', 'staff39');
        [$trip, $seats, $route, $vehicle] = $this->makeTripWithSeats(['1'], null, $this->makeVehicle('28B-390.39'));

        // Tạo xe trùng biển số -> từ chối
        $this->actingAs($admin)->post(route('admin.operators.store'), [
            'license_plate' => '28B-390.39',
            'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
            'status' => 1,
        ])->assertSessionHas('error');
        $this->assertEquals(1, Vehicle::where('license_plate', '28B-390.39')->count());

        // Nhân viên có giao dịch bán vé -> xóa nhân viên bị từ chối
        $this->actingAs($staff)->post(route('admin.counter.store'), [
            'trip_id' => $trip->id,
            'seats' => ['1'],
            'passenger_name' => 'Khách KT39',
            'passenger_phone' => '0912345678',
            'payment_method_type' => 'cash',
        ])->assertSessionHas('success');

        $this->actingAs($admin)->delete(route('admin.employees.destroy', $staff->id))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $staff->id]);
        $this->assertDatabaseHas('bookings', ['user_id' => $staff->id]);
    }
}
