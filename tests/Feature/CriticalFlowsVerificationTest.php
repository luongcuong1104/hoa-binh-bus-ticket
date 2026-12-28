<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PaymentTransaction;
use App\Models\Route;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\VnPayService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CriticalFlowsVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, ?string $username = null): User
    {
        $user = User::create([
            'username' => $username,
            'full_name' => $role === 'staff' ? 'Nhân viên Quầy A' : ($role === 'admin' ? 'Quản trị viên' : 'Khách Hàng A'),
            'email' => $email,
            'phone' => '09' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'password' => Hash::make('Password123!'),
        ]);
        $user->role = $role;
        $user->status = 1;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    private function makeTripWithSeats(array $seatCodes, ?Carbon $departure = null, string $status = 'open'): array
    {
        $route = Route::create([
            'origin' => 'Bến xe Hòa Bình',
            'destination' => 'Bến xe Mỹ Đình (Hà Nội)',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 120000,
            'status' => 1,
        ]);

        $vehicle = Vehicle::create([
            'license_plate' => '28B-' . random_int(100, 999) . '.' . random_int(10, 99),
            'vehicle_type' => 'Xe giường nằm 40 chỗ',
            'total_seats' => 40,
            'floors' => 2,
            'status' => 1,
        ]);

        $dep = $departure ?? now()->addHours(3);
        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $dep,
            'arrival_time' => $dep->copy()->addMinutes(90),
            'ticket_price' => 120000,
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

        return [$trip, $seats];
    }

    private function signVnPay(array $params): array
    {
        config([
            'services.vnpay.tmn_code' => 'TESTTMN',
            'services.vnpay.hash_secret' => 'TESTSECRETKEY123456789',
            'services.vnpay.url' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
        ]);
        ksort($params);
        $hashData = [];
        foreach ($params as $k => $v) {
            $hashData[] = urlencode((string) $k) . '=' . urlencode((string) $v);
        }
        $params['vnp_SecureHash'] = hash_hmac('sha512', implode('&', $hashData), 'TESTSECRETKEY123456789');
        return $params;
    }

    public function test_kt07_online_and_counter_competing_for_same_seat(): void
    {
        $customer = $this->makeUser('customer', 'kt07_cust@example.com');
        $staff = $this->makeUser('staff', 'kt07_staff@example.com', 'kt07staff');
        [$trip, $seats] = $this->makeTripWithSeats(['A3', 'A5']);

        // Khách trực tuyến giữ ghế A3 trước
        $res1 = $this->actingAs($customer)->post(route('booking.store'), [
            'trip_id' => $trip->id,
            'seats' => 'A3',
            'passenger_name' => 'Khách Trực Tuyến',
            'passenger_phone' => '0912345678',
            'payment_method' => 'online',
        ]);
        $res1->assertRedirect();
        $this->assertEquals('locked', $seats['A3']->fresh()->status);

        // Nhân viên quầy cố bán cùng ghế A3 -> bị từ chối
        $res2 = $this->actingAs($staff)->post(route('admin.counter.store'), [
            'trip_id' => $trip->id,
            'seats' => ['A3'],
            'passenger_name' => 'Khách Quầy',
            'passenger_phone' => '0987654321',
            'payment_method_type' => 'cash',
        ]);
        $res2->assertSessionHas('error');
        $this->assertEquals(1, Booking::count());
        $this->assertEquals(1, Ticket::where('status', '!=', 'cancelled')->count());
    }

    public function test_kt08_partial_seat_conflict_rolls_back_all(): void
    {
        $customer1 = $this->makeUser('customer', 'kt08_c1@example.com');
        $customer2 = $this->makeUser('customer', 'kt08_c2@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['A3', 'A6']);

        // A6 đã có người giữ
        $this->actingAs($customer1)->post(route('booking.store'), [
            'trip_id' => $trip->id,
            'seats' => 'A6',
            'passenger_name' => 'Khách 1',
            'passenger_phone' => '0911111111',
            'payment_method' => 'online',
        ]);

        // Khách 2 đặt A3, A6 -> hoàn tác toàn bộ, A3 vẫn available
        $res = $this->actingAs($customer2)->post(route('booking.store'), [
            'trip_id' => $trip->id,
            'seats' => 'A3,A6',
            'passenger_name' => 'Khách 2',
            'passenger_phone' => '0922222222',
            'payment_method' => 'online',
        ]);
        $res->assertSessionHas('error');
        $this->assertEquals('available', $seats['A3']->fresh()->status);
        $this->assertEquals('locked', $seats['A6']->fresh()->status);
        $this->assertEquals(1, Booking::count());
    }

    public function test_kt09_and_kt10_vnpay_return_and_ipn_idempotent(): void
    {
        $customer = $this->makeUser('customer', 'kt09@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['A1', 'A3']);

        $this->actingAs($customer)->post(route('booking.store'), [
            'trip_id' => $trip->id,
            'seats' => 'A1,A3',
            'passenger_name' => 'Khách VNPay',
            'passenger_phone' => '0912345678',
            'payment_method' => 'online',
        ]);
        $booking = Booking::firstOrFail();

        $params = $this->signVnPay([
            'vnp_TxnRef' => $booking->booking_code,
            'vnp_Amount' => (int) ($booking->total_amount * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '14500001',
            'vnp_BankCode' => 'NCB',
        ]);

        // KT09: VNPay Return thành công
        $resReturn = $this->actingAs($customer)->get(route('booking.vnpay.return', $params));
        $resReturn->assertRedirect(route('booking.ticket', $booking->booking_code));
        $this->assertEquals('paid', $booking->fresh()->payment_status);
        $this->assertEquals(2, Ticket::where('booking_id', $booking->id)->where('status', 'paid')->count());
        $this->assertEquals('booked', $seats['A1']->fresh()->status);
        $this->assertEquals('booked', $seats['A3']->fresh()->status);
        $this->assertEquals(1, PaymentTransaction::where('booking_id', $booking->id)->where('status', 'success')->count());

        // KT10: Nhận thêm IPN cùng giao dịch -> chỉ chốt 1 lần, không tạo thêm giao dịch success
        $resIpn = $this->get(route('booking.vnpay.ipn', $params));
        $resIpn->assertJson(['RspCode' => '02']);
        $this->assertEquals(1, PaymentTransaction::where('booking_id', $booking->id)->where('status', 'success')->count());
        $this->assertEquals(1, Booking::where('payment_status', 'paid')->count());
    }

    public function test_kt11_vnpay_invalid_signature_amount_and_failed_code(): void
    {
        $customer = $this->makeUser('customer', 'kt11@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['A1']);

        $this->actingAs($customer)->post(route('booking.store'), [
            'trip_id' => $trip->id,
            'seats' => 'A1',
            'passenger_name' => 'Khách Lỗi',
            'passenger_phone' => '0912345678',
            'payment_method' => 'online',
        ]);
        $booking = Booking::firstOrFail();

        config([
            'services.vnpay.tmn_code' => 'TESTTMN',
            'services.vnpay.hash_secret' => 'TESTSECRETKEY123456789',
        ]);

        // 1. Sai chữ ký
        $badSig = [
            'vnp_TxnRef' => $booking->booking_code,
            'vnp_Amount' => (int) ($booking->total_amount * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_SecureHash' => 'invalid_signature',
        ];
        $this->actingAs($customer)->get(route('booking.vnpay.return', $badSig))->assertSessionHas('error');
        $this->assertEquals('pending', $booking->fresh()->payment_status);

        // 2. Sai số tiền
        $badAmt = $this->signVnPay([
            'vnp_TxnRef' => $booking->booking_code,
            'vnp_Amount' => 5000000,
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
        ]);
        $this->actingAs($customer)->get(route('booking.vnpay.return', $badAmt))->assertSessionHas('error');
        $this->assertEquals('pending', $booking->fresh()->payment_status);

        // 3. Giao dịch thất bại (mã 24 - khách hủy) -> ghi failed
        $failedTxn = $this->signVnPay([
            'vnp_TxnRef' => $booking->booking_code,
            'vnp_Amount' => (int) ($booking->total_amount * 100),
            'vnp_ResponseCode' => '24',
            'vnp_TransactionStatus' => '02',
            'vnp_TransactionNo' => '14500099',
        ]);
        $this->actingAs($customer)->get(route('booking.vnpay.return', $failedTxn))->assertSessionHas('warning');
        $this->assertEquals('pending', $booking->fresh()->payment_status);
        $this->assertEquals(1, PaymentTransaction::where('booking_id', $booking->id)->where('status', 'failed')->count());
        $this->assertEquals(0, PaymentTransaction::where('booking_id', $booking->id)->where('status', 'success')->count());
    }

    public function test_kt12_vnpay_callback_after_hold_expiry(): void
    {
        $customer = $this->makeUser('customer', 'kt12@example.com');
        [$trip, $seats] = $this->makeTripWithSeats(['A1']);

        $this->actingAs($customer)->post(route('booking.store'), [
            'trip_id' => $trip->id,
            'seats' => 'A1',
            'passenger_name' => 'Khách Hết Hạn',
            'passenger_phone' => '0912345678',
            'payment_method' => 'online',
        ]);
        $booking = Booking::firstOrFail();
        $booking->update(['expired_at' => now()->subMinute()]);

        $params = $this->signVnPay([
            'vnp_TxnRef' => $booking->booking_code,
            'vnp_Amount' => (int) ($booking->total_amount * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '14500077',
        ]);

        $res = $this->actingAs($customer)->get(route('booking.vnpay.return', $params));
        $res->assertRedirect(route('trips.show', $trip->id));
        $res->assertSessionHas('error');
        $this->assertEquals('cancelled', $booking->fresh()->payment_status);
        $this->assertEquals('cancelled', Ticket::where('booking_id', $booking->id)->first()->status);
        $this->assertEquals('available', $seats['A1']->fresh()->status);
    }

    public function test_kt13_counter_sales_cash_and_transfer_with_staff_and_print(): void
    {
        $staff = $this->makeUser('staff', 'kt13_staff@example.com', 'nvquay13');
        [$trip, $seats] = $this->makeTripWithSeats(['A1', 'A3', 'B1', 'B3']);

        // Bán 2 ghế tiền mặt (cash)
        $this->actingAs($staff)->post(route('admin.counter.store'), [
            'trip_id' => $trip->id,
            'seats' => ['A1', 'A3'],
            'passenger_name' => 'Khách Tiền Mặt',
            'passenger_phone' => '0911111111',
            'payment_method_type' => 'cash',
        ])->assertSessionHas('success');

        // Bán 2 ghế chuyển khoản (transfer)
        $this->actingAs($staff)->post(route('admin.counter.store'), [
            'trip_id' => $trip->id,
            'seats' => ['B1', 'B3'],
            'passenger_name' => 'Khách Chuyển Khoản',
            'passenger_phone' => '0922222222',
            'payment_method_type' => 'transfer',
        ])->assertSessionHas('success');

        $cashBooking = Booking::where('payment_method', 'cash')->firstOrFail();
        $transferBooking = Booking::where('payment_method', 'transfer')->firstOrFail();

        $this->assertEquals($staff->id, $cashBooking->user_id);
        $this->assertEquals('staff', $cashBooking->booked_by);
        $this->assertEquals(2, $cashBooking->tickets()->count());

        $this->assertEquals($staff->id, $transferBooking->user_id);
        $this->assertEquals('staff', $transferBooking->booked_by);
        $this->assertEquals(2, $transferBooking->tickets()->count());

        // Bản in hiển thị tên nhân viên bán
        $firstTicket = $cashBooking->tickets()->first();
        $printRes = $this->actingAs($staff)->get(route('admin.tickets.print', $firstTicket->id));
        $printRes->assertOk();
        $printRes->assertSee($staff->full_name);
    }

    public function test_kt14_collect_payment_on_pending_booking_and_kt15_double_checkin(): void
    {
        $customer = $this->makeUser('customer', 'kt14_c@example.com');
        $staff = $this->makeUser('staff', 'kt14_s@example.com', 'nvquay14');
        [$trip, $seats] = $this->makeTripWithSeats(['A1']);

        // Tạo đơn giữ chỗ còn hạn (pending)
        $this->actingAs($customer)->post(route('booking.store'), [
            'trip_id' => $trip->id,
            'seats' => 'A1',
            'passenger_name' => 'Khách Chờ Thu Tiền',
            'passenger_phone' => '0912345678',
            'payment_method' => 'counter',
        ]);
        $booking = Booking::firstOrFail();
        $ticket = Ticket::where('booking_id', $booking->id)->firstOrFail();

        // KT14: Nhân viên xác nhận thu tiền trên đơn cũ (updateStatus -> paid)
        $this->actingAs($staff)->post(route('admin.tickets.status', $ticket->id), [
            'status' => 'paid',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals(1, Booking::count());
        $this->assertEquals(1, Ticket::count());
        $this->assertEquals('paid', $booking->fresh()->payment_status);
        $this->assertEquals('paid', $ticket->fresh()->status);
        $this->assertEquals('booked', $seats['A1']->fresh()->status);

        // KT15: Soát vé lần 1 (paid -> used)
        $this->actingAs($staff)->post(route('admin.tickets.status', $ticket->id), [
            'status' => 'used',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertEquals('used', $ticket->fresh()->status);
        $this->assertEquals('booked', $seats['A1']->fresh()->status);

        // KT15: Soát vé lần 2 -> từ chối, ghế vẫn booked
        $this->actingAs($staff)->post(route('admin.tickets.status', $ticket->id), [
            'status' => 'used',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertEquals('used', $ticket->fresh()->status);
        $this->assertEquals('booked', $seats['A1']->fresh()->status);
    }

    public function test_kt16_self_cancel_at_exact_10_minutes_before_departure(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 10, 0, 0));
        try {
            $customer = $this->makeUser('customer', 'kt16@example.com');
            [$trip, $seats] = $this->makeTripWithSeats(['A1'], Carbon::create(2026, 12, 28, 10, 10, 0), 'open');

            $booking = Booking::create([
                'booking_code' => 'HB-KT16001',
                'user_id' => $customer->id,
                'trip_id' => $trip->id,
                'passenger_name' => 'Khách KT16',
                'passenger_phone' => '0912345678',
                'total_amount' => 120000,
                'payment_method' => 'online',
                'payment_status' => 'paid',
                'booked_by' => 'customer',
            ]);
            $seats['A1']->update(['status' => 'booked']);
            $ticket = Ticket::create([
                'booking_id' => $booking->id,
                'trip_seat_id' => $seats['A1']->id,
                'ticket_code' => 'TK-KT16001',
                'price' => 120000,
                'status' => 'paid',
            ]);

            $res = $this->actingAs($customer)->post(route('booking.cancel', $booking->id), [
                'ticket_id' => $ticket->id,
            ]);
            $res->assertSessionHas('success');
            $this->assertEquals('cancelled', $ticket->fresh()->status);
            $this->assertEquals('cancelled', $booking->fresh()->payment_status);
            $this->assertEquals('available', $seats['A1']->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_kt17_under_10_minutes_requires_cancellation_request(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 28, 10, 0, 1));
        try {
            $customer = $this->makeUser('customer', 'kt17@example.com');
            // Còn đúng 9 phút 59 giây trước giờ xuất bến
            [$trip, $seats] = $this->makeTripWithSeats(['A1'], Carbon::create(2026, 12, 28, 10, 10, 0), 'open');

            $booking = Booking::create([
                'booking_code' => 'HB-KT17001',
                'user_id' => $customer->id,
                'trip_id' => $trip->id,
                'passenger_name' => 'Khách KT17',
                'passenger_phone' => '0912345678',
                'total_amount' => 120000,
                'payment_method' => 'online',
                'payment_status' => 'paid',
                'booked_by' => 'customer',
            ]);
            $seats['A1']->update(['status' => 'booked']);
            $ticket = Ticket::create([
                'booking_id' => $booking->id,
                'trip_seat_id' => $seats['A1']->id,
                'ticket_code' => 'TK-KT17001',
                'price' => 120000,
                'status' => 'paid',
            ]);

            // Tự hủy bị từ chối và chuyển sang gửi yêu cầu hủy
            $resCancel = $this->actingAs($customer)->post(route('booking.cancel', $booking->id), [
                'ticket_id' => $ticket->id,
            ]);
            $resCancel->assertSessionHas('error');
            $resCancel->assertSessionHas('open_request_cancel_code', $booking->booking_code);

            // Gửi yêu cầu hủy vé -> giữ nguyên đơn, vé, ghế khi chờ duyệt
            $resReq = $this->actingAs($customer)->post(route('booking.cancelRequest', $booking->booking_code), [
                'reason_option' => 'missed_bus',
                'refund_method' => 'cash_counter',
            ]);
            $resReq->assertSessionHas('success');
            $this->assertEquals('paid', $booking->fresh()->payment_status);
            $this->assertEquals('paid', $ticket->fresh()->status);
            $this->assertEquals('booked', $seats['A1']->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }
}
