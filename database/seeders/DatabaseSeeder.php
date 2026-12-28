<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Route;
use App\Models\SeatTemplate;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\VehicleTemplateService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Tạo các tài khoản người dùng
        $this->call(UserSeeder::class);
        $this->call(TripSeeder::class);
        $customer = User::where('email', 'khachhang@gmail.com')->first();

        // 2. Tạo Tuyến xe (routes) xuất bến từ Bến xe Hòa Bình
        $route1 = Route::firstOrCreate(
            ['origin' => 'Bến xe Hòa Bình', 'destination' => 'Bến xe Mỹ Đình (Hà Nội)'],
            [
                'distance_km' => 75,
                'duration_minutes' => 90,
                'base_price' => 100000.00,
                'status' => 1,
            ]
        );

        $route2 = Route::firstOrCreate(
            ['origin' => 'Bến xe Hòa Bình', 'destination' => 'Bến xe Yên Nghĩa (Hà Nội)'],
            [
                'distance_km' => 65,
                'duration_minutes' => 80,
                'base_price' => 80000.00,
                'status' => 1,
            ]
        );

        $route3 = Route::firstOrCreate(
            ['origin' => 'Bến xe Hòa Bình', 'destination' => 'Bến xe Giáp Bát (Hà Nội)'],
            [
                'distance_km' => 85,
                'duration_minutes' => 110,
                'base_price' => 90000.00,
                'status' => 1,
            ]
        );

        $route4 = Route::firstOrCreate(
            ['origin' => 'Bến xe Hòa Bình', 'destination' => 'Bến xe Vĩnh Niệm (Hải Phòng)'],
            [
                'distance_km' => 180,
                'duration_minutes' => 200,
                'base_price' => 180000.00,
                'status' => 1,
            ]
        );

        // 3. Tạo Phương tiện xe khách (vehicles)
        $templates = VehicleTemplateService::getTemplates();

        // Xe 1: Xe ghế ngồi 29 chỗ (1 tầng, 28 ghế khách 1..28)
        $tpl29 = $templates['Xe ghế ngồi 29 chỗ'];
        $vehicle1 = Vehicle::firstOrCreate(
            ['license_plate' => '28B-023.45'],
            [
                'vehicle_type' => $tpl29['name'],
                'total_seats' => $tpl29['total_seats'],
                'floors' => $tpl29['floors'],
                'status' => 1,
            ]
        );

        // Xe 2: Xe giường nằm 40 chỗ (2 tầng song song: 40 giường A1..C12)
        $tpl40 = $templates['Xe giường nằm 40 chỗ'];
        $vehicle2 = Vehicle::firstOrCreate(
            ['license_plate' => '28B-088.99'],
            [
                'vehicle_type' => $tpl40['name'],
                'total_seats' => $tpl40['total_seats'],
                'floors' => $tpl40['floors'],
                'status' => 1,
            ]
        );

        // 4. Tạo Sơ đồ ghế mẫu (seat_templates) đồng bộ theo VehicleTemplateService
        if ($vehicle1->seatTemplates()->count() === 0) {
            foreach ($tpl29['seats'] as $s) {
                SeatTemplate::firstOrCreate(
                    ['vehicle_id' => $vehicle1->id, 'seat_code' => $s['code']],
                    [
                        'floor' => $s['floor'],
                        'row_num' => $s['row'],
                        'col_num' => $s['col'],
                    ]
                );
            }
        }

        if ($vehicle2->seatTemplates()->count() === 0) {
            foreach ($tpl40['seats'] as $s) {
                SeatTemplate::firstOrCreate(
                    ['vehicle_id' => $vehicle2->id, 'seat_code' => $s['code']],
                    [
                        'floor' => $s['floor'],
                        'row_num' => $s['row'],
                        'col_num' => $s['col'],
                    ]
                );
            }
        }

        // 5. Tạo Chuyến xe (trips) và Ghế chuyến xe (trip_seats)
        // Chuyến 1: Tuyến Hòa Bình - Mỹ Đình hôm nay lúc 07:30
        $now = Carbon::today();
        $trip1 = Trip::firstOrCreate(
            [
                'route_id' => $route1->id,
                'vehicle_id' => $vehicle1->id,
                'departure_time' => $now->copy()->setTime(7, 30),
            ],
            [
                'arrival_time' => $now->copy()->setTime(9, 0),
                'ticket_price' => 100000.00,
                'status' => 'open',
            ]
        );

        // Chuyến 2: Tuyến Hòa Bình - Yên Nghĩa hôm nay lúc 09:00
        $trip2 = Trip::firstOrCreate(
            [
                'route_id' => $route2->id,
                'vehicle_id' => $vehicle1->id,
                'departure_time' => $now->copy()->setTime(9, 0),
            ],
            [
                'arrival_time' => $now->copy()->setTime(10, 20),
                'ticket_price' => 80000.00,
                'status' => 'open',
            ]
        );

        // Chuyến 3: Tuyến Hòa Bình - Hải Phòng hôm nay lúc 13:30 (xe giường nằm)
        $trip3 = Trip::firstOrCreate(
            [
                'route_id' => $route4->id,
                'vehicle_id' => $vehicle2->id,
                'departure_time' => $now->copy()->setTime(13, 30),
            ],
            [
                'arrival_time' => $now->copy()->setTime(16, 50),
                'ticket_price' => 180000.00,
                'status' => 'open',
            ]
        );

        // Sinh danh sách trip_seats cho trip1 từ seat_templates của vehicle1
        $templates1 = SeatTemplate::where('vehicle_id', $vehicle1->id)->get();
        foreach ($templates1 as $tpl) {
            TripSeat::firstOrCreate(
                ['trip_id' => $trip1->id, 'seat_code' => $tpl->seat_code],
                [
                    'floor' => $tpl->floor,
                    'status' => 'available',
                    'locked_until' => null,
                ]
            );
            TripSeat::firstOrCreate(
                ['trip_id' => $trip2->id, 'seat_code' => $tpl->seat_code],
                [
                    'floor' => $tpl->floor,
                    'status' => 'available',
                    'locked_until' => null,
                ]
            );
        }

        // Sinh danh sách trip_seats cho trip3 từ seat_templates của vehicle2
        $templates2 = SeatTemplate::where('vehicle_id', $vehicle2->id)->get();
        foreach ($templates2 as $tpl) {
            TripSeat::firstOrCreate(
                ['trip_id' => $trip3->id, 'seat_code' => $tpl->seat_code],
                [
                    'floor' => $tpl->floor,
                    'status' => 'available',
                    'locked_until' => null,
                ]
            );
        }

        // 6. Tạo đơn đặt vé mẫu và vé điện tử
        if ($customer) {
            $seatA01 = TripSeat::where('trip_id', $trip1->id)->where('seat_code', 'A01')->first();
            $seatA02 = TripSeat::where('trip_id', $trip1->id)->where('seat_code', 'A02')->first();

            if ($seatA01 && $seatA02) {
                $seatA01->update(['status' => 'booked']);
                $seatA02->update(['status' => 'booked']);

                $booking = Booking::firstOrCreate(
                    ['booking_code' => 'HB-202611-0001'],
                    [
                        'user_id' => $customer->id,
                        'trip_id' => $trip1->id,
                        'passenger_name' => $customer->full_name,
                        'passenger_phone' => $customer->phone,
                        'total_amount' => 200000.00,
                        'payment_method' => 'online',
                        'payment_status' => 'paid',
                        'booked_by' => 'customer',
                        'expired_at' => null,
                    ]
                );

                Ticket::firstOrCreate(
                    ['ticket_code' => 'TK-HB0001-A01'],
                    [
                        'booking_id' => $booking->id,
                        'trip_seat_id' => $seatA01->id,
                        'price' => 100000.00,
                        'status' => 'paid',
                    ]
                );

                Ticket::firstOrCreate(
                    ['ticket_code' => 'TK-HB0001-A02'],
                    [
                        'booking_id' => $booking->id,
                        'trip_seat_id' => $seatA02->id,
                        'price' => 100000.00,
                        'status' => 'paid',
                    ]
                );
            }
        }
    }
}
