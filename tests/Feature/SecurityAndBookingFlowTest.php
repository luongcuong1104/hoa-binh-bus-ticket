<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Route as BusRoute;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(string $suffix, int $status = 1): User
    {
        $user = new User([
            'full_name' => 'Khách ' . $suffix,
            'email' => "khach_{$suffix}_" . uniqid() . '@example.com',
            'phone' => '09' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'password' => Hash::make('secret123'),
        ]);
        $user->forceFill([
            'role' => 'customer',
            'status' => $status,
            'email_verified_at' => Carbon::now(),
        ])->save();

        return $user;
    }

    private function createSampleTrip(Carbon $departureTime): array
    {
        $route = BusRoute::create([
            'origin' => 'Hòa Bình',
            'destination' => 'Hà Nội',
            'distance_km' => 75,
            'duration_minutes' => 90,
            'base_price' => 120000,
            'status' => 1,
        ]);

        $vehicle = Vehicle::create([
            'license_plate' => '28B-' . random_int(100, 999) . '.' . random_int(10, 99),
            'vehicle_type' => 'Xe limosin 9 chỗ',
            'total_seats' => 9,
            'floors' => 1,
            'status' => 1,
        ]);

        $trip = Trip::create([
            'route_id' => $route->id,
            'vehicle_id' => $vehicle->id,
            'departure_time' => $departureTime,
            'arrival_time' => $departureTime->copy()->addMinutes(90),
            'ticket_price' => 120000,
            'status' => 'open',
        ]);

        $seat = TripSeat::create([
            'trip_id' => $trip->id,
            'seat_code' => 'Ghế 1',
            'floor' => 1,
            'status' => 'booked',
        ]);

        return [$trip, $seat];
    }

    public function test_customer_can_update_only_their_own_booking_passenger_details(): void
    {
        $owner = $this->createCustomer('edit_owner');
        $other = $this->createCustomer('edit_other');
        [$trip] = $this->createSampleTrip(Carbon::now()->addHours(3));
        $booking = Booking::create([
            'booking_code' => 'HB-EDIT-' . strtoupper(uniqid()),
            'user_id' => $owner->id,
            'trip_id' => $trip->id,
            'passenger_name' => 'Original',
            'passenger_phone' => '0901234567',
            'total_amount' => 120000,
            'payment_method' => 'counter',
            'payment_status' => 'pending',
            'booked_by' => 'customer',
        ]);
        $url = route('booking.passenger.update', $booking->booking_code);
        $this->actingAs($other)->get(route('booking.passenger.edit', $booking->booking_code))->assertForbidden();
        $this->actingAs($other)->patch($url, ['passenger_name' => 'Other', 'passenger_phone' => '0912345678'])->assertForbidden();
        $this->actingAs($owner)->patch($url, ['passenger_name' => '', 'passenger_phone' => ''])->assertSessionHasErrors(['passenger_name', 'passenger_phone']);
        $this->assertSame('Original', $booking->fresh()->passenger_name);
        $this->actingAs($owner)->get(route('booking.passenger.edit', $booking->booking_code))->assertOk();
        $this->actingAs($owner)->patch($url, ['passenger_name' => 'New passenger', 'passenger_phone' => '0912345678'])
            ->assertRedirect(route('booking.ticket', $booking->booking_code));
        $this->assertSame('New passenger', $booking->fresh()->passenger_name);
        $this->assertSame('0912345678', $booking->fresh()->passenger_phone);
        $this->assertNotSame('0912345678', $owner->fresh()->phone);
    }

    public function test_customer_cannot_access_another_customers_booking_or_payment(): void
    {
        $owner = $this->createCustomer('owner');
        $intruder = $this->createCustomer('intruder');
        [$trip, $seat] = $this->createSampleTrip(Carbon::now()->addHours(3));

        $booking = Booking::create([
            'booking_code' => 'HB-TEST-' . strtoupper(uniqid()),
            'user_id' => $owner->id,
            'trip_id' => $trip->id,
            'passenger_name' => $owner->full_name,
            'passenger_phone' => $owner->phone,
            'total_amount' => 120000,
            'payment_method' => 'vnpay',
            'payment_status' => 'pending',
            'booked_by' => 'customer',
            'expired_at' => Carbon::now()->addMinutes(15),
        ]);

        Ticket::create([
            'ticket_code' => 'TK-TEST-' . strtoupper(uniqid()),
            'booking_id' => $booking->id,
            'trip_seat_id' => $seat->id,
            'price' => 120000,
            'status' => 'pending',
        ]);

        $this->actingAs($intruder)
            ->get(route('booking.ticket', $booking->booking_code))
            ->assertStatus(403);

        $this->actingAs($intruder)
            ->get(route('booking.payment', $booking->booking_code))
            ->assertStatus(403);

        $this->actingAs($intruder)
            ->post(route('booking.payment.process', $booking->booking_code), ['action' => 'success'])
            ->assertStatus(403);
    }

    public function test_disabled_customer_is_logged_out_immediately(): void
    {
        $disabledUser = $this->createCustomer('locked', 0);

        $response = $this->actingAs($disabledUser)->get(route('booking.my-bookings'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_mass_assignment_blocks_role_and_status_escalation(): void
    {
        $user = new User([
            'full_name' => 'Test User',
            'email' => 'mass_' . uniqid() . '@example.com',
            'phone' => '09' . str_pad((string) random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT),
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'status' => 0,
        ]);

        $this->assertNull($user->role);
        $this->assertNull($user->status);
    }

    public function test_security_headers_are_present_on_responses(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_departed_paid_tickets_automatically_become_used(): void
    {
        $owner = $this->createCustomer('departed');
        [$trip, $seat] = $this->createSampleTrip(Carbon::now()->subMinutes(5));

        $booking = Booking::create([
            'booking_code' => 'HB-DEP-' . strtoupper(uniqid()),
            'user_id' => $owner->id,
            'trip_id' => $trip->id,
            'passenger_name' => $owner->full_name,
            'passenger_phone' => $owner->phone,
            'total_amount' => 120000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'booked_by' => 'counter',
        ]);

        $ticket = Ticket::create([
            'ticket_code' => 'TK-DEP-' . strtoupper(uniqid()),
            'booking_id' => $booking->id,
            'trip_seat_id' => $seat->id,
            'price' => 120000,
            'status' => 'paid',
        ]);

        Ticket::markDepartedTicketsAsUsed(true);

        $this->assertSame('used', $ticket->fresh()->status);
    }

    public function test_customer_cannot_book_a_departed_trip(): void
    {
        $customer = $this->createCustomer('late');
        [$trip, $seat] = $this->createSampleTrip(Carbon::now()->subMinutes(10));
        $seat->update(['status' => 'available']);

        $this->actingAs($customer)
            ->get(route('booking.checkout', ['trip_id' => $trip->id, 'seats' => $seat->seat_code]))
            ->assertRedirect(route('trips.search'));

        $this->actingAs($customer)
            ->post(route('booking.store'), [
                'trip_id' => $trip->id,
                'passenger_name' => $customer->full_name,
                'passenger_phone' => $customer->phone,
                'seats' => $seat->seat_code,
                'payment_method' => 'online',
            ])
            ->assertRedirect(route('trips.search'));

        $this->assertSame(0, Booking::where('trip_id', $trip->id)->count());
    }

    public function test_arrived_tickets_automatically_become_completed(): void
    {
        $owner = $this->createCustomer('arrived');
        [$trip, $seat] = $this->createSampleTrip(Carbon::now()->subHours(3));
        $trip->update(['arrival_time' => Carbon::now()->subMinutes(10)]);

        $booking = Booking::create([
            'booking_code' => 'HB-CMP-' . strtoupper(uniqid()),
            'user_id' => $owner->id,
            'trip_id' => $trip->id,
            'passenger_name' => $owner->full_name,
            'passenger_phone' => $owner->phone,
            'total_amount' => 120000,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'booked_by' => 'counter',
        ]);

        $ticket = Ticket::create([
            'ticket_code' => 'TK-CMP-' . strtoupper(uniqid()),
            'booking_id' => $booking->id,
            'trip_seat_id' => $seat->id,
            'price' => 120000,
            'status' => 'used',
        ]);

        Ticket::markDepartedTicketsAsUsed(true);

        $this->assertSame('completed', $ticket->fresh()->status);
    }

    public function test_trip_lifecycle_statuses_sync_automatically(): void
    {
        [$departedTrip] = $this->createSampleTrip(Carbon::now()->subMinutes(15));
        $departedTrip->update(['arrival_time' => Carbon::now()->addMinutes(45), 'status' => 'open']);

        [$completedTrip] = $this->createSampleTrip(Carbon::now()->subHours(3));
        $completedTrip->update(['arrival_time' => Carbon::now()->subMinutes(5), 'status' => 'departed']);

        [$cancelledTrip] = $this->createSampleTrip(Carbon::now()->subHours(2));
        $cancelledTrip->update(['arrival_time' => Carbon::now()->subMinutes(10), 'status' => 'cancelled']);

        Trip::syncLifecycleStatuses(true);

        $this->assertSame('departed', $departedTrip->fresh()->status);
        $this->assertSame('completed', $completedTrip->fresh()->status);
        $this->assertSame('cancelled', $cancelledTrip->fresh()->status);
    }

    public function test_vnpay_redirect_and_signed_return_flow(): void
    {
        config([
            'services.vnpay.tmn_code' => '6FL804J6',
            'services.vnpay.hash_secret' => 'RHGAIWYXGSZEGLJFOYELZQTKSVGCGQUZ',
            'services.vnpay.url' => 'https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html',
        ]);

        $owner = $this->createCustomer('vnpay');
        [$trip, $seat] = $this->createSampleTrip(Carbon::now()->addHours(4));
        $seat->update(['status' => 'locked', 'locked_until' => Carbon::now()->addMinutes(15)]);

        $booking = Booking::create([
            'booking_code' => 'HB-VNP-' . strtoupper(uniqid()),
            'user_id' => $owner->id,
            'trip_id' => $trip->id,
            'passenger_name' => $owner->full_name,
            'passenger_phone' => $owner->phone,
            'total_amount' => 120000,
            'payment_method' => 'online',
            'payment_status' => 'pending',
            'booked_by' => 'customer',
            'expired_at' => Carbon::now()->addMinutes(15),
        ]);

        $ticket = Ticket::create([
            'ticket_code' => 'TK-VNP-' . strtoupper(uniqid()),
            'booking_id' => $booking->id,
            'trip_seat_id' => $seat->id,
            'price' => 120000,
            'status' => 'pending',
        ]);

        $redirectRes = $this->actingAs($owner)
            ->post(route('booking.vnpay.redirect', $booking->booking_code));
        $redirectRes->assertRedirect();
        $this->assertStringStartsWith('https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html?', $redirectRes->headers->get('Location'));

        // Giả mạo chữ ký -> phải bị từ chối, đơn vẫn pending
        $this->actingAs($owner)
            ->get(route('booking.vnpay.return', [
                'vnp_TxnRef' => $booking->booking_code,
                'vnp_Amount' => 12000000,
                'vnp_ResponseCode' => '00',
                'vnp_TransactionStatus' => '00',
                'vnp_SecureHash' => 'tampered_hash',
            ]))
            ->assertRedirect(route('booking.my-bookings'));
        $this->assertSame('pending', $booking->fresh()->payment_status);

        // Chữ ký hợp lệ -> chốt paid & booked
        $returnParams = [
            'vnp_Amount' => '12000000',
            'vnp_BankCode' => 'NCB',
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => '6FL804J6',
            'vnp_TransactionNo' => '14551234',
            'vnp_TransactionStatus' => '00',
            'vnp_TxnRef' => $booking->booking_code,
        ];
        ksort($returnParams);
        $hashParts = [];
        foreach ($returnParams as $k => $v) {
            $hashParts[] = urlencode($k) . '=' . urlencode($v);
        }
        $returnParams['vnp_SecureHash'] = hash_hmac('sha512', implode('&', $hashParts), 'RHGAIWYXGSZEGLJFOYELZQTKSVGCGQUZ');

        $this->actingAs($owner)
            ->get(route('booking.vnpay.return', $returnParams))
            ->assertRedirect(route('booking.ticket', $booking->booking_code));

        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->assertSame('vnpay', $booking->fresh()->payment_method);
        $this->assertSame('paid', $ticket->fresh()->status);
        $this->assertSame('booked', $seat->fresh()->status);
    }

    public function test_logged_in_customer_can_open_admin_login_page(): void
    {
        $customer = $this->createCustomer('multitab');

        $this->actingAs($customer)
            ->get(route('admin.login'))
            ->assertStatus(200);
    }
}
