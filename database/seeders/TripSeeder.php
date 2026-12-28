<?php

namespace Database\Seeders;

use App\Models\Route;
use App\Models\SeatTemplate;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\Vehicle;
use App\Services\VehicleTemplateService;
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
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Mỹ Đình (Hà Nội)',
                'distance_km' => 75.0,
                'duration_minutes' => 90,
                'base_price' => 100000,
                'status' => 1,
            ],
            [
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Yên Nghĩa (Hà Nội)',
                'distance_km' => 60.0,
                'duration_minutes' => 75,
                'base_price' => 80000,
                'status' => 1,
            ],
            [
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Giáp Bát (Hà Nội)',
                'distance_km' => 80.0,
                'duration_minutes' => 100,
                'base_price' => 90000,
                'status' => 1,
            ],
            [
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Vĩnh Niệm (Hải Phòng)',
                'distance_km' => 180.0,
                'duration_minutes' => 210,
                'base_price' => 180000,
                'status' => 1,
            ],
            [
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Nam Định',
                'distance_km' => 120.0,
                'duration_minutes' => 150,
                'base_price' => 130000,
                'status' => 1,
            ],
            [
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Ninh Bình',
                'distance_km' => 105.0,
                'duration_minutes' => 130,
                'base_price' => 120000,
                'status' => 1,
            ],
            [
                'origin' => 'Bến xe Hòa Bình',
                'destination' => 'Bến xe Sơn La',
                'distance_km' => 220.0,
                'duration_minutes' => 270,
                'base_price' => 220000,
                'status' => 1,
            ],
            [
                'origin' => 'Bến xe Mỹ Đình (Hà Nội)',
                'destination' => 'Bến xe Hòa Bình',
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

        // 2. Thêm phương tiện mới nếu chưa có (đồng bộ theo VehicleTemplateService)
        $templates = VehicleTemplateService::getTemplates();
        $vehiclesData = [
            [
                'license_plate' => '28B-015.68',
                'vehicle_type' => 'Xe limosin 9 chỗ',
                'total_seats' => $templates['Xe limosin 9 chỗ']['total_seats'],
                'floors' => $templates['Xe limosin 9 chỗ']['floors'],
                'status' => 1,
            ],
            [
                'license_plate' => '28B-035.88',
                'vehicle_type' => 'Xe ghế ngồi 29 chỗ',
                'total_seats' => $templates['Xe ghế ngồi 29 chỗ']['total_seats'],
                'floors' => $templates['Xe ghế ngồi 29 chỗ']['floors'],
                'status' => 1,
            ],
            [
                'license_plate' => '28B-019.22',
                'vehicle_type' => 'Xe ghế ngồi 16 chỗ',
                'total_seats' => $templates['Xe ghế ngồi 16 chỗ']['total_seats'],
                'floors' => $templates['Xe ghế ngồi 16 chỗ']['floors'],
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
                $tpl = $templates[$vehicle->vehicle_type] ?? null;
                if ($tpl && isset($tpl['seats'])) {
                    foreach ($tpl['seats'] as $s) {
                        SeatTemplate::create([
                            'vehicle_id' => $vehicle->id,
                            'seat_code' => $s['code'],
                            'floor' => $s['floor'],
                            'row_num' => $s['row'],
                            'col_num' => $s['col'],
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
