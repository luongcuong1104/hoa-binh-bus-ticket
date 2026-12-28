<?php

namespace Tests\Feature;

use App\Models\AppNotification;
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
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FeatureExpansionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 10, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function createUser(string $role = 'customer', string $phone = '0900000001'): User
    {
        $user = new User([
            'full_name' => strtoupper($role) . ' Test',
            'phone' => $phone,
            'email' => $role . '_' . $phone . '@test.local',
            'password' => Hash::make('Password123!'),
        ]);
        $user->role = $role;
        $user->status = 1;
        $user->email_verified_at = Carbon::now();
        $user->save();

        return $user;
    }

    private function createRoute(
        string $origin = 'Bến xe Hòa Bình',
        string $destination = 'Bến xe Mỹ Đình (Hà Nội)'
    ): Route {
        return Route::create([
            'origin' => $origin,
            'destination' => $destination,
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 120000,
            'status' => 1,
        ]);
    }

    private function createVehicle(string $plate = '28B-012.34', ?string $assistantPhone = '0912345678'): Vehicle
    {
        return Vehicle::create([
            'license_plate' => $plate,
            'vehicle_type' => 'Xe giường nằm 40 chỗ',
            'assistant_phone' => $assistantPhone,
            'total_seats' => 40,
            'floors' => 2,
            'status' => 1,
        ]);
    }

    /**
     * @return array{trip: Trip, seat: TripSeat, booking: Booking, ticket: Ticket}
     */
    private function createPaidBooking(
        User $customer,
        Route $route,
        Vehicle $vehicle,
        string $tripStatus = 'open',
        ?Carbon $departureTime = null,
        ?Carbon $arrivalTime = null,
        string $bookingCode = 'HB-TEST01'
    ): array {
        $dep = $departureTime ?? Carbon::now()->addHours(2);
        $arr = $arrivalTime ?? $dep->copy()->addMinutes(90);

        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $dep,
            'arrival_time' => $arr,
            'ticket_price' => 150000,
            'status' => $tripStatus,
        ]);

        $seat = TripSeat::create([
            'trip_id' => $trip->id,
            'seat_code' => 'A01',
            'floor' => 1,
            'status' => 'booked',
        ]);

        $booking = Booking::create([
            'booking_code' => $bookingCode,
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => $customer->full_name,
            'passenger_phone' => $customer->phone,
            'total_amount' => 150000,
            'payment_method' => 'vnpay',
            'payment_status' => 'paid',
        ]);

        $ticket = Ticket::create([
            'booking_id' => $booking->id,
            'trip_seat_id' => $seat->id,
            'ticket_code' => $bookingCode . '-A01',
            'price' => 150000,
            'status' => 'unused',
        ]);

        return compact('trip', 'seat', 'booking', 'ticket');
    }

    public function test_admin_can_create_and_update_vehicle_assistant_phone_and_display_it(): void
    {
        $admin = $this->createUser('admin', '0988000001');
        $customer = $this->createUser('customer', '0988000002');
        $route = $this->createRoute();

        $this->actingAs($admin)->post(route('admin.operators.store'), [
            'license_plate' => '28B-099.99',
            'assistant_phone' => '0987654321',
            'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
            'total_seats' => 15,
            'floors' => 1,
            'status' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $vehicle = Vehicle::where('license_plate', '28B-099.99')->firstOrFail();
        $this->assertSame('0987654321', $vehicle->assistant_phone);
        $this->assertGreaterThan(0, SeatTemplate::where('vehicle_id', $vehicle->id)->count());

        $this->actingAs($admin)->put(route('admin.operators.update', $vehicle->id), [
            'license_plate' => '28B-099.99',
            'assistant_phone' => '0911222333',
            'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
            'total_seats' => 15,
            'status' => 1,
        ])->assertRedirect();

        $vehicle->refresh();
        $this->assertSame('0911222333', $vehicle->assistant_phone);

        $data = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'open',
            Carbon::now()->addHours(3)
        );

        $this->actingAs($customer)
            ->get(route('trips.show', $data['trip']->id))
            ->assertOk()
            ->assertSee('0911222333');

        $this->actingAs($customer)
            ->get(route('booking.ticket', $data['booking']->booking_code))
            ->assertOk()
            ->assertSee('0911222333');

        $this->actingAs($customer)
            ->get(route('booking.my-bookings'))
            ->assertOk()
            ->assertSee('0911222333');

        $this->actingAs($customer)
            ->get(route('customer.home'))
            ->assertOk()
            ->assertSee($customer->full_name)
            ->assertSee('Các chuyến chuẩn bị xuất bến')
            ->assertSee('28B-099.99');
    }

    public function test_customer_can_cancel_directly_before_departure_even_within_two_hours(): void
    {
        $customer = $this->createUser('customer', '0901000001');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle();

        $data = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'open',
            Carbon::now()->addMinutes(45)
        );

        $this->actingAs($customer)
            ->post(route('booking.cancel', $data['booking']->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('cancelled', $data['booking']->fresh()->payment_status);
        $this->assertSame('cancelled', $data['ticket']->fresh()->status);
        $this->assertSame('available', $data['seat']->fresh()->status);
    }

    public function test_customer_must_request_cancellation_after_departure_and_admin_gets_notified(): void
    {
        $admin = $this->createUser('admin', '0902000001');
        $customer = $this->createUser('customer', '0902000002');
        $stranger = $this->createUser('customer', '0902000003');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle();

        $data = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'departed',
            Carbon::now()->subMinutes(20),
            Carbon::now()->addMinutes(70),
            'HB-DEP01'
        );

        // Hủy trực tiếp bị chặn khi chuyến đã xuất bến
        $this->actingAs($customer)
            ->post(route('booking.cancel', $data['booking']->id))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('paid', $data['booking']->fresh()->payment_status);

        // Chặn IDOR từ người dùng khác
        $this->actingAs($stranger)
            ->post(route('booking.cancelRequest', $data['booking']->booking_code), [
                'reason' => 'Yêu cầu giả mạo',
            ])
            ->assertForbidden();

        // Chủ đơn gửi yêu cầu hủy đơn thành công
        $this->actingAs($customer)
            ->post(route('booking.cancelRequest', $data['booking']->booking_code), [
                'reason' => 'Tôi đến bến muộn nên bị lỡ chuyến xe này.',
                'refund_bank_info' => 'VCB - 0123456789 - CUSTOMER TEST',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $cancelReq = CancellationRequest::where('booking_id', $data['booking']->id)->first();
        $this->assertNotNull($cancelReq);
        $this->assertSame('pending', $cancelReq->status);
        $this->assertSame('VCB - 0123456789 - CUSTOMER TEST', $cancelReq->refund_bank_info);

        // Admin nhận được thông báo trong app_notifications
        $adminNotif = AppNotification::where('user_id', $admin->id)
            ->where('type', 'cancellation_request')
            ->first();
        $this->assertNotNull($adminNotif);
        $this->assertStringContainsString('HB-DEP01', $adminNotif->title);

        // Không cho phép tạo trùng yêu cầu khi đang pending
        $this->actingAs($customer)
            ->post(route('booking.cancelRequest', $data['booking']->booking_code), [
                'reason' => 'Gửi trùng lần hai',
            ])
            ->assertRedirect()
            ->assertSessionHas('info');
        $this->assertSame(1, CancellationRequest::where('booking_id', $data['booking']->id)->count());
    }

    public function test_admin_can_approve_cancellation_request_with_bank_transfer_and_cash_counter(): void
    {
        $admin = $this->createUser('admin', '0903000001');
        $staff = $this->createUser('staff', '0903000002');
        $customer = $this->createUser('customer', '0903000003');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle();

        // Trường hợp 1: Chuyến đang chạy (departed) -> duyệt hoàn chuyển khoản + giải phóng ghế
        $depData = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'departed',
            Carbon::now()->subMinutes(15),
            Carbon::now()->addMinutes(75),
            'HB-APP01'
        );

        $depReq = CancellationRequest::create([
            'booking_id' => $depData['booking']->id,
            'user_id' => $customer->id,
            'reason' => 'Quên giờ khởi hành, chưa lên xe.',
            'refund_bank_info' => 'BIDV - 99887766',
            'status' => 'pending',
        ]);

        // Nhân viên không có quyền duyệt
        $this->actingAs($staff)
            ->post(route('admin.cancellation_requests.approve', $depReq->id), [
                'refund_method' => 'bank_transfer',
                'refund_amount' => 150000,
            ])
            ->assertForbidden();

        // Admin duyệt bằng chuyển khoản
        $this->actingAs($admin)
            ->post(route('admin.cancellation_requests.approve', $depReq->id), [
                'refund_method' => 'bank_transfer',
                'refund_amount' => 150000,
                'admin_note' => 'Đã chuyển khoản hoàn đủ 100%.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $depReq->refresh();
        $this->assertSame('approved', $depReq->status);
        $this->assertSame('bank_transfer', $depReq->refund_method);
        $this->assertSame(150000.0, (float) $depReq->refund_amount);
        $this->assertSame('cancelled', $depData['booking']->fresh()->payment_status);
        $this->assertSame('cancelled', $depData['ticket']->fresh()->status);
        $this->assertSame('available', $depData['seat']->fresh()->status);

        $this->assertDatabaseHas('payment_transactions', [
            'booking_id' => $depData['booking']->id,
            'gateway' => 'bank_transfer',
            'status' => 'refunded',
        ]);

        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $customer->id,
            'type' => 'cancel_request_approved',
        ]);

        // Trường hợp 2: Chuyến đã hoàn thành (completed) -> duyệt trả tiền mặt tại quầy, KHÔNG giải phóng ghế
        $compData = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'completed',
            Carbon::now()->subHours(4),
            Carbon::now()->subHours(2),
            'HB-APP02'
        );

        $compReq = CancellationRequest::create([
            'booking_id' => $compData['booking']->id,
            'user_id' => $customer->id,
            'reason' => 'Chưa kịp ra bến.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.cancellation_requests.approve', $compReq->id), [
                'refund_method' => 'cash_counter',
                'refund_amount' => 120000,
                'admin_note' => 'Khách nhận tiền mặt tại quầy vé số 1.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('approved', $compReq->fresh()->status);
        $this->assertSame('cash_counter', $compReq->fresh()->refund_method);
        $this->assertSame('cancelled', $compData['booking']->fresh()->payment_status);
        $this->assertSame('booked', $compData['seat']->fresh()->status);
    }

    public function test_admin_can_reject_cancellation_request_and_booking_remains_paid(): void
    {
        $admin = $this->createUser('admin', '0904000001');
        $customer = $this->createUser('customer', '0904000002');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle();

        $data = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'completed',
            Carbon::now()->subHours(3),
            Carbon::now()->subHour(),
            'HB-REJ01'
        );

        $req = CancellationRequest::create([
            'booking_id' => $data['booking']->id,
            'user_id' => $customer->id,
            'reason' => 'Muốn hoàn vé.',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.cancellation_requests.reject', $req->id), [
                'admin_note' => 'Hệ thống ghi nhận hành khách đã quét mã lên xe.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $req->refresh();
        $this->assertSame('rejected', $req->status);
        $this->assertSame('paid', $data['booking']->fresh()->payment_status);
        $this->assertSame('unused', $data['ticket']->fresh()->status);

        $notif = AppNotification::where('user_id', $customer->id)
            ->where('type', 'cancel_request_rejected')
            ->first();
        $this->assertNotNull($notif);
        $this->assertStringContainsString('quét mã lên xe', $notif->message);
    }

    public function test_trip_lifecycle_notifications_dedup_and_notification_routes(): void
    {
        $customer = $this->createUser('customer', '0905000001');
        $otherUser = $this->createUser('customer', '0905000002');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle('28B-777.88', '0977888999');

        // 1. Chuyến sắp khởi hành (sau 20 phút)
        $upcoming = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'open',
            Carbon::now()->addMinutes(20),
            Carbon::now()->addMinutes(110),
            'HB-LIFE1'
        );

        // 2. Chuyến đã đến giờ khởi hành (đang là open trong DB -> syncLifecycleStatuses chuyển thành departed)
        $departing = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'open',
            Carbon::now()->subMinutes(5),
            Carbon::now()->addMinutes(85),
            'HB-LIFE2'
        );

        // 3. Chuyến đã quá giờ cập bến -> syncLifecycleStatuses chuyển thành completed
        $completing = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'departed',
            Carbon::now()->subMinutes(120),
            Carbon::now()->subMinutes(10),
            'HB-LIFE3'
        );

        // 4. Đơn đã hủy trên chuyến sắp khởi hành -> KHÔNG nhận thông báo
        $cancelledSeat = TripSeat::create([
            'trip_id' => $upcoming['trip']->id,
            'seat_code' => 'A02',
            'floor' => 1,
            'status' => 'available',
        ]);
        Booking::create([
            'booking_code' => 'HB-CANC1',
            'user_id' => $customer->id,
            'trip_id' => $upcoming['trip']->id,
            'passenger_name' => $customer->full_name,
            'passenger_phone' => $customer->phone,
            'total_amount' => 150000,
            'payment_method' => 'vnpay',
            'payment_status' => 'cancelled',
        ]);
        $this->assertNotNull($cancelledSeat);

        $this->artisan('trips:notify-lifecycle')->assertExitCode(0);

        $this->assertSame('departed', $departing['trip']->fresh()->status);
        $this->assertSame('completed', $completing['trip']->fresh()->status);

        $this->assertSame(1, AppNotification::where('user_id', $customer->id)->where('type', 'trip_upcoming')->count());
        $this->assertSame(1, AppNotification::where('user_id', $customer->id)->where('type', 'trip_departed')->count());
        $this->assertSame(1, AppNotification::where('user_id', $customer->id)->where('type', 'trip_completed')->count());
        $this->assertSame(3, AppNotification::where('user_id', $customer->id)->count());

        // Chạy lại không sinh trùng
        app(NotificationService::class)->dispatchTripLifecycleNotifications();
        $this->assertSame(3, AppNotification::where('user_id', $customer->id)->count());

        // Kiểm tra endpoints JSON & HTML & IDOR
        $this->actingAs($customer)
            ->getJson(route('notifications.latest'))
            ->assertOk()
            ->assertJsonPath('unread_count', 3);

        $this->actingAs($customer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Chuyến xe sắp khởi hành')
            ->assertSee('0977888999');

        $notif = AppNotification::where('user_id', $customer->id)->firstOrFail();

        $this->actingAs($otherUser)
            ->postJson(route('notifications.read', $notif->id))
            ->assertNotFound();

        $this->actingAs($customer)
            ->postJson(route('notifications.read', $notif->id))
            ->assertOk()
            ->assertJsonPath('unread_count', 2);

        $this->actingAs($customer)
            ->postJson(route('notifications.readAll'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_route_station_names_normalization_migration_unifies_and_deduplicates(): void
    {
        $vehicle = $this->createVehicle();

        $firstId = DB::table('routes')->insertGetId([
            'origin' => 'Hòa Bình',
            'destination' => 'Hà Nội (Mỹ Đình)',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 110000,
            'status' => 1,
        ]);

        $secondId = DB::table('routes')->insertGetId([
            'origin' => 'Hòa Bình',
            'destination' => 'Bến xe Mỹ Đình (Hà Nội)',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 120000,
            'status' => 1,
        ]);

        $tripId = DB::table('trips')->insertGetId([
            'route_id' => $secondId,
            'vehicle_id' => $vehicle->id,
            'departure_time' => Carbon::now()->addDay()->toDateTimeString(),
            'arrival_time' => Carbon::now()->addDay()->addMinutes(90)->toDateTimeString(),
            'ticket_price' => 110000,
            'status' => 'open',
        ]);

        $migration = require database_path('migrations/2026_12_08_000001_normalize_route_station_names.php');
        $migration->up();

        $this->assertDatabaseMissing('routes', ['id' => $secondId]);
        $this->assertDatabaseHas('routes', [
            'id' => $firstId,
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Mỹ Đình (Hà Nội)',
        ]);
        $this->assertDatabaseHas('trips', [
            'id' => $tripId,
            'route_id' => $firstId,
        ]);
    }

    public function test_structured_cancellation_request_reason_options_and_refund_methods(): void
    {
        $customer = $this->createUser('customer', '0908111222');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle();

        // Case 1: reason_option = 'missed_bus' + refund_method = 'cash_counter'
        $data1 = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'departed',
            Carbon::now()->subMinutes(10),
            Carbon::now()->addMinutes(80),
            'HB-STR01'
        );

        $this->actingAs($customer)
            ->post(route('booking.cancelRequest', $data1['booking']->booking_code), [
                'reason_option' => 'missed_bus',
                'refund_method' => 'cash_counter',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $req1 = CancellationRequest::where('booking_id', $data1['booking']->id)->firstOrFail();
        $this->assertSame('Lỡ chuyến xe / Đến bến muộn', $req1->reason);
        $this->assertSame('cash_counter', $req1->refund_method);
        $this->assertNull($req1->refund_bank_info);

        // Case 2: reason_option = 'other' (requires reason_custom) + refund_method = 'bank_transfer' (requires bank fields)
        $data2 = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'completed',
            Carbon::now()->subHours(3),
            Carbon::now()->subHours(1),
            'HB-STR02'
        );

        // Thiếu thông tin ngân hàng khi chọn bank_transfer -> validation error
        $this->actingAs($customer)
            ->post(route('booking.cancelRequest', $data2['booking']->booking_code), [
                'reason_option' => 'other',
                'reason_custom' => 'Gia đình có việc gấp.',
                'refund_method' => 'bank_transfer',
            ])
            ->assertSessionHasErrors(['bank_name', 'bank_account_number', 'bank_account_holder']);

        $this->actingAs($customer)
            ->post(route('booking.cancelRequest', $data2['booking']->booking_code), [
                'reason_option' => 'other',
                'reason_custom' => 'Gia đình có việc gấp.',
                'refund_method' => 'bank_transfer',
                'bank_name' => 'Vietcombank',
                'bank_account_number' => '0123456789',
                'bank_account_holder' => 'nguyen van a',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $req2 = CancellationRequest::where('booking_id', $data2['booking']->id)->firstOrFail();
        $this->assertSame('Gia đình có việc gấp.', $req2->reason);
        $this->assertSame('bank_transfer', $req2->refund_method);
        $this->assertSame('Vietcombank - 0123456789 - NGUYEN VAN A', $req2->refund_bank_info);
    }

    public function test_notifications_latest_includes_trip_summary_for_map_visualization(): void
    {
        $customer = $this->createUser('customer', '0909222333');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle();

        $data = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'departed',
            Carbon::now()->subMinutes(30),
            Carbon::now()->addMinutes(60),
            'HB-MAP01'
        );

        app(NotificationService::class)->dispatchTripLifecycleNotifications();

        $response = $this->actingAs($customer)
            ->getJson(route('notifications.latest'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $item = $response->json('items.0');
        $this->assertNotNull($item['trip_summary']);
        $this->assertSame('Bến xe Hòa Bình', $item['trip_summary']['origin']);
        $this->assertSame('Bến xe Mỹ Đình (Hà Nội)', $item['trip_summary']['destination']);
        $this->assertGreaterThanOrEqual(8, $item['trip_summary']['progress']);
        $this->assertLessThanOrEqual(95, $item['trip_summary']['progress']);
        $this->assertGreaterThan(0, $item['trip_summary']['speed_kmh']);
        $this->assertNotNull($item['trip_summary']['origin_lat']);
        $this->assertNotNull($item['trip_summary']['dest_lng']);
    }

    public function test_route_map_service_and_endpoints_work_for_all_routes_and_admin(): void
    {
        $admin = $this->createUser('admin', '0909333444');
        $customer = $this->createUser('customer', '0909444555');

        $route = \App\Models\Route::create([
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Thanh Hóa',
            'distance_km' => 145,
            'duration_minutes' => 180,
            'base_price' => 180000,
            'status' => 1,
        ]);
        $vehicle = $this->createVehicle();

        $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'departed',
            Carbon::now()->subMinutes(45),
            Carbon::now()->addMinutes(135),
            'HB-TH01'
        );

        // RouteMapService nhận diện linh hoạt tên bến mới (Thanh Hóa)
        $coord = app(\App\Services\RouteMapService::class)->resolveStationCoord('Bến xe Thanh Hóa');
        $this->assertEqualsWithDelta(19.8067, $coord['lat'], 0.01);

        // API roadGeometry trả về mảng tọa độ [lng, lat]
        $this->actingAs($customer)
            ->getJson(route('map.roadGeometry', [
                'orig_lat' => 20.8172,
                'orig_lng' => 105.3376,
                'dest_lat' => 19.8067,
                'dest_lng' => 105.7764,
            ]))
            ->assertOk()
            ->assertJsonStructure(['coordinates']);

        // Admin Routes hiển thị Mini Map Lộ trình
        $this->actingAs($admin)
            ->get(route('admin.routes'))
            ->assertOk()
            ->assertSee('Hành trình chi tiết')
            ->assertSee('Bến xe Thanh Hóa');

        // Vé của tôi hiển thị nút và modal lộ trình
        $this->actingAs($customer)
            ->get(route('booking.my-bookings'))
            ->assertOk()
            ->assertSee('Bản đồ lộ trình chuyến xe')
            ->assertSee('Lộ trình');

        // Admin thêm tuyến có sẵn trong route_geometries.json -> tự lưu path_coordinates vào DB
        $this->actingAs($admin)
            ->post(route('admin.routes.store'), [
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Vĩnh Niệm (Hải Phòng)',
                'distance_km' => 150,
                'duration_minutes' => 165,
                'base_price' => 180000,
                'status' => 1,
            ])
            ->assertRedirect();

        $savedRoute = \App\Models\Route::where('destination', 'Bến xe Vĩnh Niệm (Hải Phòng)')->firstOrFail();
        $this->assertIsArray($savedRoute->path_coordinates);
        $this->assertGreaterThan(10, count($savedRoute->path_coordinates));

        // Tạo 1 chuyến mở bán trong ngày hôm nay cho tuyến Hải Phòng để test Bán vé tại quầy & Quản lý chuyến xe
        $openDeparture = Carbon::now()->addHours(2)->startOfMinute();
        $openTrip = \App\Models\Trip::create([
            'route_id' => $savedRoute->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $openDeparture,
            'arrival_time' => $openDeparture->copy()->addMinutes(165),
            'ticket_price' => 180000,
            'status' => 'open',
        ]);

        // Bán vé tại quầy hiển thị Mini Map lộ trình chuyến đang chọn
        $this->actingAs($admin)
            ->get(route('admin.counter.index', [
                'date' => $openDeparture->format('Y-m-d'),
                'trip_id' => $openTrip->id,
            ]))
            ->assertOk()
            ->assertSee('Hành trình chi tiết')
            ->assertSee('Bến xe Vĩnh Niệm (Hải Phòng)');

        // Quản lý chuyến xe hiển thị Mini Map trực tiếp và API groupDays có map_payload
        $this->actingAs($admin)
            ->get(route('admin.trips'))
            ->assertOk()
            ->assertSee('Hành trình chi tiết')
            ->assertSee('Bến xe Vĩnh Niệm (Hải Phòng)');

        $groupDaysRes = $this->actingAs($admin)
            ->getJson(route('admin.trips.groupDays', [
                'route_id' => $savedRoute->id,
                'vehicle_id' => $vehicle->id,
                'departure_clock' => $openDeparture->format('H:i'),
            ]))
            ->assertOk();

        $this->assertSame('Bến xe Vĩnh Niệm (Hải Phòng)', $groupDaysRes->json('items.0.map_payload.destination'));
        $this->assertNotEmpty($groupDaysRes->json('items.0.map_payload.path_coordinates'));
    }

    public function test_homepage_header_search_and_admin_customer_workspace_switching(): void
    {
        $admin = $this->createUser('admin', '0909555666');
        $customer = $this->createUser('customer', '0909666777');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle();

        $trip = \App\Models\Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => Carbon::now()->addHours(3),
            'arrival_time' => Carbon::now()->addHours(5),
            'ticket_price' => 110000,
            'status' => 'open',
        ]);

        // Khách vãng lai: chỉ thấy Trang chủ, Trang khách hàng và khung tìm kiếm (ẩn Trang quản trị)
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Trang chủ')
            ->assertSee('Trang khách hàng')
            ->assertDontSee('Trang quản trị')
            ->assertSee('Tìm chuyến xe');

        // Cổng đăng nhập quản trị riêng (/admin/login) hoạt động bình thường
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Đăng nhập nội bộ');

        // Khách hàng đã đăng nhập: không thấy nút Trang quản trị ở cả Trang chủ lẫn menu khách hàng
        $this->actingAs($customer)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('Trang quản trị');

        // Khách vãng lai có thể tìm chuyến, xem sơ đồ ghế và thấy Mini Map Lộ trình
        $this->get(route('trips.search'))
            ->assertOk()
            ->assertSee('Bến xe Hòa Bình')
            ->assertSee('Hành trình chi tiết');

        $this->get(route('booking.online'))
            ->assertOk()
            ->assertSee('Đặt Vé Online')
            ->assertSee('Hành trình chi tiết');

        $this->get(route('trips.show', $trip->id))
            ->assertOk()
            ->assertSee('Hành trình chi tiết');

        $this->getJson(route('map.roadGeometry', [
            'orig_lat' => 20.8172,
            'orig_lng' => 105.3376,
            'dest_lat' => 21.0285,
            'dest_lng' => 105.7782,
        ]))->assertOk()->assertJsonStructure(['coordinates']);

        // Chi tiết vé điện tử cũng hiển thị Mini Map Lộ trình
        $paidData = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'open',
            Carbon::now()->addHours(4),
            Carbon::now()->addHours(6),
            'HB-UMAP1'
        );
        $this->actingAs($customer)
            ->get(route('booking.ticket', $paidData['booking']->booking_code))
            ->assertOk()
            ->assertSee('Hành trình chi tiết');

        // Khách hàng thông thường: menu không có Trang quản trị
        $this->actingAs($customer)
            ->get(route('customer.home'))
            ->assertOk()
            ->assertSee('Tìm chuyến xe')
            ->assertSee('Vé của tôi')
            ->assertSee('Về trang chủ')
            ->assertDontSee('Trang quản trị');

        // Admin vào trang chủ công khai thấy cả 3 nút text trên Header
        $this->actingAs($admin)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Trang chủ')
            ->assertSee('Trang khách hàng')
            ->assertSee('Trang quản trị');

        // Admin sang Trang khách hàng -> dùng menu khách hàng + có nút chuyển sang Trang quản trị
        $this->actingAs($admin)
            ->get(route('customer.home'))
            ->assertOk()
            ->assertSee('Về trang chủ')
            ->assertSee('Trang quản trị')
            ->assertSee('Vé của tôi');

        // Admin vào trang Quản trị -> dùng menu quản trị + có nút chuyển sang Trang khách hàng
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Về trang chủ')
            ->assertSee('Trang khách hàng');
    }

    public function test_homepage_and_search_use_route_selector_and_filter_by_route_id(): void
    {
        $routeA = Route::create([
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Mỹ Đình',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 150000,
            'status' => 1,
        ]);

        $routeB = Route::create([
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Vĩnh Niệm',
            'distance_km' => 185,
            'duration_minutes' => 210,
            'base_price' => 250000,
            'status' => 1,
        ]);

        $vehicleA = Vehicle::create([
            'vehicle_type' => 'Limousine 9 chỗ',
            'license_plate' => '28A-11111',
            'total_seats' => 9,
            'seat_layout_type' => 'limousine_9',
            'status' => 1,
        ]);

        $vehicleB = Vehicle::create([
            'vehicle_type' => 'Giường nằm 40 chỗ',
            'license_plate' => '28B-22222',
            'total_seats' => 40,
            'seat_layout_type' => 'sleeper_40',
            'status' => 1,
        ]);

        $tripA = Trip::create([
            'route_id' => $routeA->id,
            'vehicle_id' => $vehicleA->id,
            'departure_time' => Carbon::now()->addHours(2),
            'arrival_time' => Carbon::now()->addHours(4),
            'ticket_price' => 150000,
            'status' => 'open',
        ]);

        $tripB = Trip::create([
            'route_id' => $routeB->id,
            'vehicle_id' => $vehicleB->id,
            'departure_time' => Carbon::now()->addHours(3),
            'arrival_time' => Carbon::now()->addHours(6),
            'ticket_price' => 250000,
            'status' => 'open',
        ]);

        // Trang chủ chỉ còn 1 bộ chọn Tuyến đường thay vì Chọn bến đi / Chọn bến đến
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Tuyến đường')
            ->assertSee('Tất cả tuyến đường')
            ->assertDontSee('Chọn bến đi')
            ->assertDontSee('Chọn bến đến');

        // Tìm chuyến xe lọc theo route_id chỉ trả về chuyến thuộc tuyến A
        $this->get(route('trips.search', ['route_id' => $routeA->id]))
            ->assertOk()
            ->assertSee('Tuyến đường')
            ->assertSee('Tất cả tuyến đường')
            ->assertSee(route('trips.show', $tripA->id))
            ->assertDontSee(route('trips.show', $tripB->id))
            ->assertDontSee('Tất cả điểm đi')
            ->assertDontSee('Tất cả điểm đến');

        // Đặt vé online cũng lọc chính xác theo route_id
        $this->get(route('booking.online', ['route_id' => $routeA->id]))
            ->assertOk()
            ->assertSee('Đặt Vé Online')
            ->assertSee(route('trips.show', $tripA->id))
            ->assertDontSee(route('trips.show', $tripB->id));
    }

    public function test_admin_check_vehicles_detects_overlap_and_route_continuity(): void
    {
        $admin = $this->createUser('admin', '0909888999');

        $routeHbToHn = Route::create([
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Mỹ Đình (Hà Nội)',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 150000,
            'status' => 1,
        ]);

        $routeHnToHb = Route::create([
            'origin' => 'Bến xe Mỹ Đình (Hà Nội)',
            'destination' => 'Bến xe Hòa Bình',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 150000,
            'status' => 1,
        ]);

        $routeHbToHp = Route::create([
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Vĩnh Niệm (Hải Phòng)',
            'distance_km' => 185,
            'duration_minutes' => 210,
            'base_price' => 250000,
            'status' => 1,
        ]);

        $vehicle = $this->createVehicle();
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        // Xe chạy Hòa Bình -> Hà Nội từ 07:00 đến 08:30 ngày mai
        Trip::create([
            'route_id' => $routeHbToHn->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => Carbon::parse($targetDate . ' 07:00'),
            'arrival_time' => Carbon::parse($targetDate . ' 08:30'),
            'ticket_price' => 150000,
            'status' => 'open',
        ]);

        // 1. Trùng khung giờ (07:30 - 09:00) -> báo đúng "Xe đã trùng lịch chạy"
        $overlapRes = $this->actingAs($admin)->getJson(route('admin.trips.checkVehicles', [
            'route_id' => $routeHbToHn->id,
            'schedule_mode' => 'single',
            'single_date' => $targetDate,
            'single_clock' => '07:30',
        ]))->assertOk();

        $this->assertSame('Xe đã trùng lịch chạy', $overlapRes->json("busy.{$vehicle->id}.label"));

        // 2. Sau giờ đến (10:00) nhưng chọn tuyến xuất phát từ Hòa Bình (xe đang ở Hà Nội) -> báo "Xe không đúng tuyến"
        $wrongRouteRes = $this->actingAs($admin)->getJson(route('admin.trips.checkVehicles', [
            'route_id' => $routeHbToHp->id,
            'schedule_mode' => 'single',
            'single_date' => $targetDate,
            'single_clock' => '10:00',
        ]))->assertOk();

        $this->assertSame('Xe đang ở Bến xe Mỹ Đình (Hà Nội)', $wrongRouteRes->json("busy.{$vehicle->id}.label"));

        // 3. Sau giờ đến (10:00) và chọn đúng tuyến từ Hà Nội -> Hòa Bình -> xe sẵn sàng (không nằm trong busy)
        $validReturnRes = $this->actingAs($admin)->getJson(route('admin.trips.checkVehicles', [
            'route_id' => $routeHnToHb->id,
            'schedule_mode' => 'single',
            'single_date' => $targetDate,
            'single_clock' => '10:00',
        ]))->assertOk();

        $this->assertNull($validReturnRes->json("busy.{$vehicle->id}"));
    }

    public function test_auth_otp_flows_profile_otp_and_ui_cleanups(): void
    {
        $customer = $this->createUser('customer', '0909777888');
        $customer->forceFill([
            'email' => 'otp-test@example.com',
            'password' => bcrypt('123456'),
            'email_verified_at' => now(),
        ])->save();

        // 1. Trang đăng nhập bỏ "Ghi nhớ đăng nhập" và có "Quên mật khẩu?"
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Ghi nhớ đăng nhập')
            ->assertSee('Quên mật khẩu?');

        // 2. Luồng Quên mật khẩu qua 2 bước: Xác thực OTP -> Đổi mật khẩu
        $this->post(route('password.email'), ['email' => 'otp-test@example.com'])
            ->assertRedirect(route('password.verify'));

        $customer->refresh();
        $this->assertNotEmpty($customer->email_verification_code);

        // Chưa xác thực OTP mà vào thẳng form đổi mật khẩu -> bị đẩy về bước xác thực OTP
        $this->get(route('password.reset'))
            ->assertRedirect(route('password.verify'));

        // Sai OTP bị từ chối ở bước 1
        $this->post(route('password.verify.submit'), [
            'email' => 'otp-test@example.com',
            'otp' => '000000',
        ])->assertSessionHasErrors('otp');

        // Đúng OTP -> chuyển sang form đặt mật khẩu mới
        $this->post(route('password.verify.submit'), [
            'email' => 'otp-test@example.com',
            'otp' => $customer->email_verification_code,
        ])->assertRedirect(route('password.reset'));

        $this->get(route('password.reset'))->assertOk();

        // Bước 2: Đổi mật khẩu thành công
        $this->post(route('password.store'), [
            'password' => '654321',
            'password_confirmation' => '654321',
        ])->assertRedirect(route('login'));

        $customer->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('654321', $customer->password));

        // 3. Trang Tài khoản hiển thị gọn gàng & trang Đổi mật khẩu riêng yêu cầu OTP Email
        $this->actingAs($customer)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Tài khoản & Cài đặt')
            ->assertSee('Thông tin cá nhân')
            ->assertSee('Cập nhật');

        $this->actingAs($customer)
            ->get(route('profile.password'))
            ->assertOk()
            ->assertSee('Lấy mã OTP');

        // Đổi mật khẩu thiếu/sai OTP bị từ chối
        $this->actingAs($customer)
            ->put(route('password.update'), [
                'current_password' => '654321',
                'password' => 'abcdef',
                'password_confirmation' => 'abcdef',
                'otp' => '111111',
            ])
            ->assertSessionHasErrorsIn('updatePassword', ['otp']);

        // Gửi OTP từ trang Đổi mật khẩu & đổi mật khẩu thành công
        $this->actingAs($customer)
            ->postJson(route('password.send_otp'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $profileOtp = $customer->fresh()->email_verification_code;
        $this->actingAs($customer)
            ->put(route('password.update'), [
                'current_password' => '654321',
                'password' => 'abcdef',
                'password_confirmation' => 'abcdef',
                'otp' => $profileOtp,
            ])
            ->assertRedirect(route('profile.password'));

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('abcdef', $customer->fresh()->password));

        // 4. Thông báo không còn text "Có bản đồ lộ trình"
        $this->actingAs($customer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertDontSee('Có bản đồ lộ trình');

        // 5. Tìm chuyến (/tim-chuyen) bỏ thanh trạng thái bước 1, Đặt vé online (/dat-ve-online) vẫn giữ
        $this->get(route('trips.search'))
            ->assertOk()
            ->assertDontSee('Vé điện tử');

        $this->get(route('booking.online'))
            ->assertOk()
            ->assertSee('Vé điện tử')
            ->assertDontSee('main-topbar-back');

        // 6. Quản lý xe & sơ đồ ghế: thanh lọc trắng ngà, bỏ icon sofa, trạng thái Tạm dừng màu đỏ, header có nút Back và bỏ text tiêu đề
        $admin = $this->createUser('admin', '0909333444');
        Vehicle::create([
            'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
            'license_plate' => '28A-99999',
            'total_seats' => 15,
            'floors' => 1,
            'status' => 0,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.operators'))
            ->assertOk()
            ->assertSee('bg-[#F9F8F4]', false)
            ->assertSee('bg-rose-50 text-rose-700', false)
            ->assertDontSee('admin-topbar-back')
            ->assertDontSee('fa-couch');
    }

    public function test_counter_ticket_booking_records_staff_and_displays_in_ticket_management(): void
    {
        $staff = $this->createUser('staff', '0909888777');
        $staff->full_name = 'Nguyễn Thu Ngân';
        $staff->username = 'nv_thungan01';
        $staff->save();

        $customer = $this->createUser('customer', '0909111222');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle('28B-668.88');

        $dep = Carbon::now()->addHours(4);
        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $dep,
            'arrival_time' => $dep->copy()->addMinutes(90),
            'ticket_price' => 120000,
            'status' => 'open',
        ]);

        TripSeat::create([
            'trip_id' => $trip->id,
            'seat_code' => 'A01',
            'floor' => 1,
            'status' => 'available',
        ]);
        $onlineSeat = TripSeat::create([
            'trip_id' => $trip->id,
            'seat_code' => 'A02',
            'floor' => 1,
            'status' => 'booked',
        ]);

        // 1. Màn hình bán vé tại quầy hiển thị tên nhân viên đang đăng nhập
        $this->actingAs($staff)
            ->get(route('admin.counter.index', ['trip_id' => $trip->id, 'date' => $dep->toDateString()]))
            ->assertOk()
            ->assertSee('NV bán vé: Nguyễn Thu Ngân (nv_thungan01)');

        // 2. Nhân viên bán vé tại quầy -> lưu đúng user_id nhân viên, booked_by = staff và payment_method = transfer
        $this->actingAs($staff)
            ->post(route('admin.counter.store'), [
                'trip_id' => $trip->id,
                'passenger_name' => 'Khách Mua Tại Quầy',
                'passenger_phone' => '0987654321',
                'seats' => ['A01'],
                'payment_method_type' => 'transfer',
            ])
            ->assertRedirect();

        $counterBooking = Booking::where('passenger_phone', '0987654321')->firstOrFail();
        $this->assertSame($staff->id, $counterBooking->user_id);
        $this->assertSame('staff', $counterBooking->booked_by);
        $this->assertSame('transfer', $counterBooking->payment_method);
        $this->assertTrue($counterBooking->isCounterBooking());

        // Tạo thêm 1 đơn khách đặt online để đối chiếu
        $onlineBooking = Booking::create([
            'booking_code' => 'HB-ONLINE99',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách Đặt Online',
            'passenger_phone' => '0911222333',
            'total_amount' => 120000,
            'payment_method' => 'online',
            'payment_status' => 'paid',
            'booked_by' => 'customer',
        ]);
        Ticket::create([
            'ticket_code' => 'TK-ONLINE99',
            'booking_id' => $onlineBooking->id,
            'trip_seat_id' => $onlineSeat->id,
            'price' => 120000,
            'status' => 'paid',
        ]);

        // 3. Vào Quản lý vé / Chi tiết vé: hiển thị thông tin người thực hiện trong chi tiết & tìm kiếm được theo username nhân viên
        $this->actingAs($staff)
            ->get(route('admin.tickets.index'))
            ->assertOk()
            ->assertSee('Nguyễn Thu Ngân')
            ->assertSee('Người thực hiện (Đặt tại quầy)')
            ->assertSee('@nv_thungan01')
            ->assertSee('Đặt online')
            ->assertSee('Thời gian đặt')
            ->assertSee('Lịch sử in vé');

        $this->actingAs($staff)
            ->get(route('admin.tickets.index', ['search' => 'nv_thungan01']))
            ->assertOk()
            ->assertSee($counterBooking->booking_code)
            ->assertDontSee('HB-ONLINE99');

        // 4. Phiếu in vé: đơn tại quầy có dòng Nhân viên xuất vé, ghi nhận người in, thời gian in, số lần in
        $this->actingAs($staff)
            ->get(route('admin.tickets.print', $counterBooking->id))
            ->assertOk()
            ->assertSee('Nhân viên xuất vé:')
            ->assertSee('Nguyễn Thu Ngân (nv_thungan01)');

        $counterBooking->refresh();
        $this->assertSame($staff->id, $counterBooking->printed_by);
        $this->assertNotNull($counterBooking->printed_at);
        $this->assertSame(1, $counterBooking->print_count);

        $this->actingAs($staff)
            ->get(route('admin.tickets.print', $counterBooking->id))
            ->assertOk();
        $this->assertSame(2, $counterBooking->fresh()->print_count);

        $this->actingAs($staff)
            ->get(route('admin.tickets.print', $onlineBooking->id))
            ->assertOk()
            ->assertDontSee('Nhân viên xuất vé:');

        // 5. Vé của tôi của tài khoản nhân viên không bị lẫn đơn bán hộ khách lẻ tại quầy
        $this->actingAs($staff)
            ->get(route('booking.my-bookings'))
            ->assertOk()
            ->assertDontSee($counterBooking->booking_code);
    }

    public function test_customer_cannot_self_cancel_within_ten_minutes_and_transitions_to_cancellation_request(): void
    {
        $admin = $this->createUser('admin', '0908000001');
        $customer = $this->createUser('customer', '0908000002');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle('28B-777.88');

        // Còn 5 phút (< 10 phút) trước giờ khởi hành
        $data = $this->createPaidBooking(
            $customer,
            $route,
            $vehicle,
            'open',
            Carbon::now()->addMinutes(5),
            Carbon::now()->addMinutes(95),
            'HB-TEN05'
        );

        // Giao diện lịch sử vé hiển thị nút "Yêu cầu hủy đơn" thay vì nút "Hủy vé"
        $this->actingAs($customer)
            ->get(route('booking.my-bookings'))
            ->assertOk()
            ->assertSee('Yêu cầu hủy đơn')
            ->assertDontSee('<span>Hủy vé</span>', false);

        // Ngoại lệ 5a: hết thời hạn tự hủy trong lúc thao tác -> từ chối hủy trực tiếp & chuyển sang luồng gửi yêu cầu hủy vé
        $this->actingAs($customer)
            ->post(route('booking.cancel', $data['booking']->id))
            ->assertRedirect()
            ->assertSessionHas('error')
            ->assertSessionHas('open_request_cancel_code', 'HB-TEN05');

        $this->assertSame('paid', $data['booking']->fresh()->payment_status);

        // Luồng thay thế 2a: gửi yêu cầu hủy vé & hoàn tiền thành công khi còn < 10 phút
        $this->actingAs($customer)
            ->post(route('booking.cancelRequest', 'HB-TEN05'), [
                'reason_option' => 'missed_bus',
                'refund_method' => 'cash_counter',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cancellation_requests', [
            'booking_id' => $data['booking']->id,
            'status' => 'pending',
            'refund_method' => 'cash_counter',
        ]);
        $this->assertDatabaseHas('app_notifications', [
            'user_id' => $admin->id,
            'type' => 'cancellation_request',
        ]);
    }

    public function test_status_consistency_across_bookings_tickets_and_trip_seats(): void
    {
        $admin = $this->createUser('admin', '0907111222');
        $customer = $this->createUser('customer', '0907333444');
        $route = $this->createRoute();
        $vehicle = $this->createVehicle('28B-909.09');

        $dep = Carbon::now()->addHours(3);
        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $dep,
            'arrival_time' => $dep->copy()->addMinutes(90),
            'ticket_price' => 100000,
            'status' => 'open',
        ]);

        $seat1 = TripSeat::create([
            'trip_id' => $trip->id,
            'seat_code' => 'A01',
            'floor' => 1,
            'status' => 'locked',
            'locked_until' => Carbon::now()->subMinutes(5),
        ]);
        $seat2 = TripSeat::create([
            'trip_id' => $trip->id,
            'seat_code' => 'A02',
            'floor' => 1,
            'status' => 'locked',
            'locked_until' => Carbon::now()->addMinutes(20),
        ]);

        // 1. releaseExpiredLockedSeats đồng bộ cả 3 bảng: seat -> available, booking -> expired, ticket -> cancelled
        $expiredBooking = Booking::create([
            'booking_code' => 'HB-EXP01',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách Hết Hạn',
            'passenger_phone' => '0907333444',
            'total_amount' => 100000,
            'payment_method' => 'online',
            'payment_status' => Booking::STATUS_PENDING,
            'booked_by' => 'customer',
            'expired_at' => Carbon::now()->subMinutes(5),
        ]);
        $expiredTicket = Ticket::create([
            'ticket_code' => 'TK-EXP01',
            'booking_id' => $expiredBooking->id,
            'trip_seat_id' => $seat1->id,
            'price' => 100000,
            'status' => Ticket::STATUS_PENDING,
        ]);

        app(\App\Services\BookingService::class)->releaseExpiredLockedSeats($trip->id);

        $this->assertSame(TripSeat::STATUS_AVAILABLE, $seat1->fresh()->status);
        $this->assertSame(Booking::STATUS_EXPIRED, $expiredBooking->fresh()->payment_status);
        $this->assertSame(Ticket::STATUS_CANCELLED, $expiredTicket->fresh()->status);

        // 2. Ghế đã giải phóng có thể tạo vé active mới, nhưng không thể tạo 2 vé active cùng trỏ vào 1 ghế
        $activeBooking = Booking::create([
            'booking_code' => 'HB-ACT01',
            'user_id' => $customer->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Khách Hợp Lệ',
            'passenger_phone' => '0907333444',
            'total_amount' => 100000,
            'payment_method' => 'online',
            'payment_status' => Booking::STATUS_PAID,
            'booked_by' => 'customer',
        ]);
        Ticket::create([
            'ticket_code' => 'TK-ACT01',
            'booking_id' => $activeBooking->id,
            'trip_seat_id' => $seat1->id,
            'price' => 100000,
            'status' => Ticket::STATUS_PAID,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Ticket::create([
            'ticket_code' => 'TK-DUP01',
            'booking_id' => $activeBooking->id,
            'trip_seat_id' => $seat1->id,
            'price' => 100000,
            'status' => Ticket::STATUS_PENDING,
        ]);
    }
}
