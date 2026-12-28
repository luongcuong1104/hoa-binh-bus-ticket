<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeatTemplate;
use App\Models\TripSeat;
use App\Models\Vehicle;
use App\Services\VehicleTemplateService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleController extends Controller
{
    /**
     * Danh sách phương tiện xe & cấu hình sơ đồ ghế.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = Vehicle::withCount(['trips', 'seatTemplates'])->with(['seatTemplates' => function ($q) {
            $q->orderBy('floor', 'asc')->orderBy('row_num', 'asc')->orderBy('col_num', 'asc');
        }]);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('license_plate', 'like', "%{$search}%")
                    ->orWhere('vehicle_type', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('status', (int) $status);
        }

        $vehicles = $query->orderBy('id', 'desc')->paginate(12)->withQueryString();
        $templates = VehicleTemplateService::getTemplates();

        return view('admin.operators.index', compact('vehicles', 'search', 'status', 'templates'));
    }

    /**
     * Thêm mới phương tiện & sinh sơ đồ ghế mẫu.
     */
    public function store(Request $request)
    {
        $request->validate([
            'license_plate' => 'required|string|max:20',
            'vehicle_type' => 'required|string|max:50',
            'assistant_phone' => 'nullable|string|max:20',
            'total_seats' => 'nullable|integer|min:1|max:100',
            'floors' => 'nullable|in:1,2',
            'status' => 'required|in:0,1',
        ]);

        $licensePlate = strtoupper(trim($request->license_plate));

        if (Vehicle::whereRaw('UPPER(TRIM(license_plate)) = ?', [$licensePlate])->exists()) {
            return back()->withInput()->with('error', 'Biển số xe đã tồn tại!');
        }

        return DB::transaction(function () use ($request, $licensePlate) {
            $type = trim($request->vehicle_type);
            $allTemplates = VehicleTemplateService::getTemplates();
            $tpl = $allTemplates[$type] ?? null;

            $totalSeats = $tpl ? $tpl['total_seats'] : (int) $request->total_seats;
            $floors = $tpl ? $tpl['floors'] : (int) $request->floors;

            $vehicle = Vehicle::create([
                'license_plate' => $licensePlate,
                'vehicle_type' => $type,
                'assistant_phone' => $request->filled('assistant_phone') ? trim((string) $request->assistant_phone) : null,
                'total_seats' => $totalSeats,
                'floors' => $floors,
                'status' => $request->status,
            ]);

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
            } else {
                for ($i = 1; $i <= $totalSeats; $i++) {
                    SeatTemplate::create([
                        'vehicle_id' => $vehicle->id,
                        'seat_code' => 'G' . sprintf('%02d', $i),
                        'floor' => 1,
                        'row_num' => (int) ceil($i / 4),
                        'col_num' => (($i - 1) % 4) + 1,
                    ]);
                }
            }

            return back()->with('success', 'Thêm xe mới thành công!');
        });
    }

    /**
     * Cập nhật thông tin xe khách.
     */
    public function update(Request $request, $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        $request->validate([
            'license_plate' => 'required|string|max:20',
            'vehicle_type' => 'required|string|max:50',
            'assistant_phone' => 'nullable|string|max:20',
            'total_seats' => 'nullable|integer|min:1|max:100',
            'status' => 'required|in:0,1',
        ]);

        $licensePlate = strtoupper(trim($request->license_plate));

        $duplicate = Vehicle::where('id', '!=', $id)
            ->whereRaw('UPPER(TRIM(license_plate)) = ?', [$licensePlate])
            ->exists();

        if ($duplicate) {
            return back()->withInput()->with('error', 'Biển số xe đã tồn tại!');
        }

        $type = trim($request->vehicle_type);
        $allTemplates = VehicleTemplateService::getTemplates();
        $tpl = $allTemplates[$type] ?? null;

        DB::transaction(function () use ($vehicle, $request, $licensePlate, $type, $tpl) {
            $oldType = $vehicle->vehicle_type;

            $assistantPhone = $request->filled('assistant_phone') ? trim((string) $request->assistant_phone) : null;

            if ($tpl && isset($tpl['seats'])) {
                $vehicle->update([
                    'license_plate' => $licensePlate,
                    'vehicle_type' => $tpl['name'],
                    'assistant_phone' => $assistantPhone,
                    'total_seats' => $tpl['total_seats'],
                    'floors' => $tpl['floors'],
                    'status' => $request->status,
                ]);

                if ($oldType !== $tpl['name'] || $vehicle->seatTemplates()->count() !== count($tpl['seats'])) {
                    $vehicle->seatTemplates()->delete();
                    foreach ($tpl['seats'] as $s) {
                        SeatTemplate::create([
                            'vehicle_id' => $vehicle->id,
                            'seat_code' => $s['code'],
                            'floor' => $s['floor'],
                            'row_num' => $s['row'],
                            'col_num' => $s['col'],
                        ]);
                    }
                    $this->syncVehicleTripsSeatMap($vehicle);
                }
            } else {
                $vehicle->update([
                    'license_plate' => $licensePlate,
                    'vehicle_type' => $type,
                    'assistant_phone' => $assistantPhone,
                    'total_seats' => $request->total_seats,
                    'status' => $request->status,
                ]);
            }
        });

        return back()->with('success', 'Cập nhật xe thành công!');
    }

    /**
     * Xóa phương tiện nếu không có lịch trình hoạt động.
     */
    public function destroy($id)
    {
        $vehicle = Vehicle::findOrFail($id);

        $activeTrips = $vehicle->trips()
            ->where(function ($q) {
                $q->whereIn('status', ['open', 'scheduled'])
                    ->orWhere('departure_time', '>=', Carbon::now());
            })
            ->exists();

        if ($activeTrips) {
            return back()->with('error', 'Không thể xóa xe đang có lịch chạy!');
        }

        $plate = $vehicle->license_plate;

        DB::transaction(function () use ($vehicle) {
            $vehicle->seatTemplates()->delete();
            $vehicle->delete();
        });

        return back()->with('success', 'Xóa xe thành công!');
    }

    /**
     * Cập nhật sơ đồ ghế mẫu cho xe.
     */
    public function updateSeatTemplate(Request $request, $id)
    {
        $vehicle = Vehicle::findOrFail($id);

        $request->validate([
            'template_name' => 'nullable|string',
            'vehicle_type' => 'nullable|string|max:50',
            'floors' => 'nullable|in:1,2',
            'seat_codes' => 'nullable|string',
        ]);

        $templateName = $request->input('template_name') ?: $request->input('vehicle_type');
        $allTemplates = VehicleTemplateService::getTemplates();

        DB::transaction(function () use ($vehicle, $request, $templateName, $allTemplates) {
            if ($templateName && isset($allTemplates[$templateName])) {
                $tpl = $allTemplates[$templateName];
                $vehicle->update([
                    'vehicle_type' => $tpl['name'],
                    'total_seats' => $tpl['total_seats'],
                    'floors' => $tpl['floors'],
                ]);

                $vehicle->seatTemplates()->delete();

                foreach ($tpl['seats'] as $s) {
                    SeatTemplate::create([
                        'vehicle_id' => $vehicle->id,
                        'seat_code' => $s['code'],
                        'floor' => $s['floor'],
                        'row_num' => $s['row'],
                        'col_num' => $s['col'],
                    ]);
                }
            } else {
                $floors = (int) $request->input('floors', 1);
                $rawCodes = preg_split('/[\s,]+/', trim($request->input('seat_codes', '')));
                $seatCodes = array_values(array_filter(array_map(fn($c) => mb_substr(trim($c), 0, 10), $rawCodes)));
                $totalCount = count($seatCodes);

                if ($totalCount > 0) {
                    $vehicle->update([
                        'total_seats' => $totalCount,
                        'floors' => $floors,
                        'vehicle_type' => $request->input('vehicle_type', $vehicle->vehicle_type),
                    ]);

                    $vehicle->seatTemplates()->delete();

                    if ($floors === 1) {
                        foreach ($seatCodes as $index => $code) {
                            $i = $index + 1;
                            SeatTemplate::create([
                                'vehicle_id' => $vehicle->id,
                                'seat_code' => $code,
                                'floor' => 1,
                                'row_num' => (int) ceil($i / 4),
                                'col_num' => (($i - 1) % 4) + 1,
                            ]);
                        }
                    } else {
                        $perFloor = (int) ceil($totalCount / 2);
                        foreach ($seatCodes as $index => $code) {
                            $i = $index + 1;
                            $floorNum = ($i <= $perFloor) ? 1 : 2;
                            $seatIdx = ($i <= $perFloor) ? $i : ($i - $perFloor);
                            SeatTemplate::create([
                                'vehicle_id' => $vehicle->id,
                                'seat_code' => $code,
                                'floor' => $floorNum,
                                'row_num' => (int) ceil($seatIdx / 3),
                                'col_num' => (($seatIdx - 1) % 3) + 1,
                            ]);
                        }
                    }
                }
            }

            $this->syncVehicleTripsSeatMap($vehicle);
        });

        return back()->with('success', 'Cập nhật sơ đồ ghế thành công!');
    }

    /**
     * Đồng bộ lại sơ đồ ghế (trip_seats) cho các chuyến xe sắp chạy chưa có vé đặt.
     */
    private function syncVehicleTripsSeatMap(Vehicle $vehicle): void
    {
        $templates = $vehicle->seatTemplates()->get();
        if ($templates->isEmpty()) {
            return;
        }

        $trips = $vehicle->trips()
            ->where('departure_time', '>=', Carbon::now())
            ->whereDoesntHave('tripSeats', function ($q) {
                $q->where('status', '!=', 'available');
            })
            ->get();

        foreach ($trips as $trip) {
            $trip->tripSeats()->delete();
            $rows = $templates->map(fn ($tpl) => [
                'trip_id' => $trip->id,
                'seat_code' => $tpl->seat_code,
                'floor' => $tpl->floor,
                'status' => 'available',
                'locked_until' => null,
            ])->all();

            TripSeat::insert($rows);
        }
    }
}
