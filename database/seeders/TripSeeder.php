<?php

namespace Database\Seeders;

use App\Models\Route;
use App\Models\SeatTemplate;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TripSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Thêm các tuyến xe phong phú
        $routesData = [
            [
                'origin' => 'Hòa Bình',
                'destination' => 'Hà Nội (Mỹ Đình)',
                'distance_km' => 75.0,
                'duration_minutes' => 90,
                'base_price' => 100000,
                'status' => 1,
            ],
            [
                'origin' => 'Hòa Bình',
                'destination' => 'Hà Nội (Yên Nghĩa)',
                'distance_km' => 60.0,
                'duration_minutes' => 75,
                'base_price' => 80000,
                'status' => 1,
            ],
            [
                'origin' => 'Hòa Bình',
                'destination' => 'Hà Nội (Giáp Bát)',
                'distance_km' => 80.0,
                'duration_minutes' => 100,
                'base_price' => 90000,
                'status' => 1,
            ],
            [
                'origin' => 'Hòa Bình',
                'destination' => 'Hải Phòng (Vĩnh Niệm)',
                'distance_km' => 180.0,
                'duration_minutes' => 210,
                'base_price' => 180000,
                'status' => 1,
            ],
            [
                'origin' => 'Hòa Bình',
                'destination' => 'Nam Định',
                'distance_km' => 120.0,
                'duration_minutes' => 150,
                'base_price' => 130000,
                'status' => 1,
            ],
            [
                'origin' => 'Hòa Bình',
                'destination' => 'Ninh Bình',
                'distance_km' => 105.0,
                'duration_minutes' => 130,
                'base_price' => 120000,
                'status' => 1,
            ],
            [
                'origin' => 'Hòa Bình',
                'destination' => 'Sơn La',
                'distance_km' => 220.0,
                'duration_minutes' => 270,
                'base_price' => 220000,
                'status' => 1,
            ],
            [
                'origin' => 'Hà Nội (Mỹ Đình)',
                'destination' => 'Hòa Bình',
                'distance_km' => 75.0,
                'duration_minutes' => 90,
                'base_price' => 100000,
                'status' => 1,
            ],
        ];

        foreach ($routesData as $r) {
            Route::firstOrCreate(
                ['origin' => $r['origin'], 'destination' => $r['destination']],
                $r
            );
        }

        // Cập nhật các tuyến cũ có chữ Bến xe cho chuẩn với form tìm kiếm
        Route::where('origin', 'Bến xe Hòa Bình')->update(['origin' => 'Hòa Bình']);

        // 2. Thêm phương tiện mới nếu chưa có
        $vehiclesData = [
            [
                'license_plate' => '28B-015.68',
                'vehicle_type' => 'Limousine 34 phòng',
                'total_seats' => 34,
                'status' => 1,
            ],
            [
                'license_plate' => '28B-035.88',
                'vehicle_type' => 'Giường nằm 40 chỗ',
                'total_seats' => 40,
                'status' => 1,
            ],
            [
                'license_plate' => '28B-019.22',
                'vehicle_type' => 'Ghế ngồi 29 chỗ',
                'total_seats' => 29,
                'status' => 1,
            ],
        ];

        foreach ($vehiclesData as $v) {
            $vehicle = Vehicle::firstOrCreate(
                ['license_plate' => $v['license_plate']],
                $v
            );

            // Sinh sơ đồ mẫu cho xe nếu chưa có
            if ($vehicle->seatTemplates()->count() === 0) {
                if ($vehicle->total_seats === 34) {
                    // Limousine 34 phòng (Tầng 1: 17 phòng, Tầng 2: 17 phòng)
                    for ($floor = 1; $floor <= 2; $floor++) {
                        $prefix = $floor === 1 ? 'A' : 'B';
                        for ($i = 1; $i <= 17; $i++) {
                            SeatTemplate::create([
                                'vehicle_id' => $vehicle->id,
                                'seat_code' => sprintf('%s%02d', $prefix, $i),
                                'floor' => $floor,
                                'row_num' => (int) ceil($i / 3),
                                'col_num' => (($i - 1) % 3) + 1,
                            ]);
                        }
                    }
                } elseif ($vehicle->total_seats === 40) {
                    for ($floor = 1; $floor <= 2; $floor++) {
                        $prefix = $floor === 1 ? 'A' : 'B';
                        for ($i = 1; $i <= 20; $i++) {
                            SeatTemplate::create([
                                'vehicle_id' => $vehicle->id,
                                'seat_code' => sprintf('%s%02d', $prefix, $i),
                                'floor' => $floor,
                                'row_num' => (int) ceil($i / 3),
                                'col_num' => (($i - 1) % 3) + 1,
                            ]);
                        }
                    }
                } else {
                    for ($i = 1; $i <= $vehicle->total_seats; $i++) {
                        SeatTemplate::create([
                            'vehicle_id' => $vehicle->id,
                            'seat_code' => sprintf('G%02d', $i),
                            'floor' => 1,
                            'row_num' => (int) ceil($i / 4),
                            'col_num' => (($i - 1) % 4) + 1,
                        ]);
                    }
                }
            }
        }

        // 3. Sinh các chuyến xe chạy hàng ngày: hôm nay, ngày mai, và 7 ngày tới
        $allRoutes = Route::where('status', 1)->get();
        $allVehicles = Vehicle::with('seatTemplates')->where('status', 1)->get();

        $departureHours = ['06:30', '07:30', '08:45', '10:00', '11:30', '13:15', '14:45', '16:00', '17:30', '19:00'];

        $today = Carbon::today();

        for ($dayOffset = 0; $dayOffset <= 7; $dayOffset++) {
            $currentDate = $today->copy()->addDays($dayOffset);

            foreach ($allRoutes as $routeIndex => $route) {
                // Mỗi tuyến chạy 2 - 3 chuyến mỗi ngày
                $slot1 = $departureHours[($routeIndex * 2) % count($departureHours)];
                $slot2 = $departureHours[($routeIndex * 2 + 1) % count($departureHours)];

                foreach ([$slot1, $slot2] as $slot) {
                    $depTime = Carbon::parse($currentDate->format('Y-m-d') . ' ' . $slot);
                    $arrTime = $depTime->copy()->addMinutes($route->duration_minutes);

                    $assignedVehicle = $allVehicles[$routeIndex % $allVehicles->count()];

                    $trip = Trip::firstOrCreate(
                        [
                            'route_id' => $route->id,
                            'departure_time' => $depTime,
                        ],
                        [
                            'vehicle_id' => $assignedVehicle->id,
                            'arrival_time' => $arrTime,
                            'ticket_price' => $route->base_price,
                            'status' => 'open',
                        ]
                    );

                    // Tự động sao chép toàn bộ ghế từ seat_templates sang trip_seats
                    if ($trip->tripSeats()->count() === 0) {
                        $templates = $assignedVehicle->seatTemplates;
                        foreach ($templates as $st) {
                            TripSeat::create([
                                'trip_id' => $trip->id,
                                'seat_code' => $st->seat_code,
                                'floor' => $st->floor,
                                'status' => 'available',
                            ]);
                        }
                    }
                }
            }
        }
    }
}
