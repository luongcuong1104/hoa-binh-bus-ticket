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
}
