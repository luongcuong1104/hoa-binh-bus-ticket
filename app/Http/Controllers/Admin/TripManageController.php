<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use App\Models\SeatTemplate;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TripManageController extends Controller
{
    /**
     * Danh sách lịch trình chuyến xe.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $routeId = $request->input('route_id');
        $status = $request->input('status');
        $date = $request->input('date');

        $query = Trip::with(['route', 'vehicle', 'tripSeats']);

        if ($search) {
            $query->where(function ($outer) use ($search) {
                $outer->whereHas('route', function ($q) use ($search) {
                    $q->where('origin', 'like', "%{$search}%")
                        ->orWhere('destination', 'like', "%{$search}%");
                })->orWhereHas('vehicle', function ($q) use ($search) {
                    $q->where('license_plate', 'like', "%{$search}%");
                });
            });
        }

        if ($routeId) {
            $query->where('route_id', $routeId);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($date) {
            $query->whereDate('departure_time', $date);
        }

        $trips = $query->orderBy('departure_time', 'desc')->paginate(15);
        $routes = Route::where('status', 1)->orderBy('origin')->get();
        $vehicles = Vehicle::where('status', 1)->orderBy('license_plate')->get();

        return view('admin.trips.index', compact('trips', 'routes', 'vehicles', 'search', 'routeId', 'status', 'date'));
    }

    /**
     * Thêm chuyến xe mới & tự động sinh danh sách ghế từ sơ đồ mẫu.
     */
    public function store(Request $request)
    {
        $request->validate([
            'route_id' => 'required|exists:routes,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'departure_time' => 'required|date|after:now',
            'arrival_time' => 'nullable|date|after:departure_time',
            'ticket_price' => 'required|numeric|min:0',
            'status' => 'nullable|in:open,departed,cancelled',
        ], [
            'route_id.required' => 'Vui lòng chọn tuyến đường.',
            'vehicle_id.required' => 'Vui lòng chọn xe khách.',
            'departure_time.required' => 'Vui lòng nhập thời gian khởi hành.',
            'departure_time.after' => 'Thời gian khởi hành phải từ thời điểm hiện tại trở đi.',
            'arrival_time.after' => 'Thời gian đến phải sau thời gian khởi hành.',
            'ticket_price.required' => 'Vui lòng nhập giá vé.',
        ]);

        $route = Route::findOrFail($request->route_id);
        $vehicle = Vehicle::findOrFail($request->vehicle_id);

        if ((int) $vehicle->status !== 1) {
            return back()->withInput()->with('error', 'Xe đang tạm ngưng hoạt động!');
        }

        $departureTime = Carbon::parse($request->departure_time);
        $arrivalTime = $request->arrival_time
            ? Carbon::parse($request->arrival_time)
            : $departureTime->copy()->addMinutes($route->duration_minutes ?? 120);

        if ($this->hasScheduleConflict($vehicle->id, $departureTime, $arrivalTime)) {
            return back()->withInput()->with('error', 'Xe bị trùng lịch chạy!');
        }

        return DB::transaction(function () use ($request, $departureTime, $arrivalTime, $vehicle) {
            $trip = Trip::create([
                'route_id' => $request->route_id,
                'vehicle_id' => $vehicle->id,
                'departure_time' => $departureTime,
                'arrival_time' => $arrivalTime,
                'ticket_price' => $request->ticket_price,
                'status' => $request->status ?: 'open',
            ]);

            $this->initializeTripSeats($trip, $vehicle);

            return back()->with('success', 'Thêm chuyến xe thành công!');
        });
    }

    /**
     * Cập nhật lịch trình chuyến xe.
     */
    public function update(Request $request, $id)
    {
        $trip = Trip::findOrFail($id);

        $request->validate([
            'route_id' => 'required|exists:routes,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'departure_time' => 'required|date',
            'arrival_time' => 'required|date|after:departure_time',
            'ticket_price' => 'required|numeric|min:0',
            'status' => 'required|in:open,departed,cancelled',
        ]);

        $vehicle = Vehicle::findOrFail($request->vehicle_id);
        $departureTime = Carbon::parse($request->departure_time);
        $arrivalTime = Carbon::parse($request->arrival_time);

        if ($this->hasScheduleConflict($vehicle->id, $departureTime, $arrivalTime, $trip->id)) {
            return back()->withInput()->with('error', 'Xe bị trùng lịch chạy!');
        }

        if ($trip->vehicle_id != $vehicle->id) {
            $hasBooking = Booking::where('trip_id', $trip->id)
                ->whereIn('payment_status', ['paid', 'pending'])
                ->exists();
            if ($hasBooking) {
                return back()->withInput()->with('error', 'Không thể đổi xe khi đã có khách đặt vé!');
            }
        }

        return DB::transaction(function () use ($trip, $request, $departureTime, $arrivalTime, $vehicle) {
            $oldVehicleId = $trip->vehicle_id;

            $trip->update([
                'route_id' => $request->route_id,
                'vehicle_id' => $vehicle->id,
                'departure_time' => $departureTime,
                'arrival_time' => $arrivalTime,
                'ticket_price' => $request->ticket_price,
                'status' => $request->status,
            ]);

            if ($oldVehicleId != $vehicle->id) {
                $trip->tripSeats()->delete();
                $this->initializeTripSeats($trip, $vehicle);
            }

            return back()->with('success', 'Cập nhật chuyến xe thành công!');
        });
    }

    /**
     * Xóa chuyến xe nếu chưa có vé hoạt động.
     */
    public function destroy($id)
    {
        $trip = Trip::with(['bookings', 'tripSeats'])->findOrFail($id);

        $hasBooking = $trip->bookings()->whereIn('payment_status', ['paid', 'pending'])->exists();
        $hasReservedSeats = $trip->tripSeats()->whereIn('status', ['booked', 'locked'])->exists();

        if ($hasBooking || $hasReservedSeats) {
            return back()->with('error', 'Không thể xóa chuyến xe đã có khách đặt!');
        }

        return DB::transaction(function () use ($trip) {
            $trip->tripSeats()->delete();
            $trip->bookings()->delete();
            $trip->delete();

            return back()->with('success', 'Xóa chuyến xe thành công!');
        });
    }

    protected function hasScheduleConflict(int $vehicleId, Carbon $departureTime, Carbon $arrivalTime, ?int $excludeTripId = null): bool
    {
        $query = Trip::where('vehicle_id', $vehicleId)
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($departureTime, $arrivalTime) {
                $q->whereBetween('departure_time', [$departureTime, $arrivalTime])
                    ->orWhereBetween('arrival_time', [$departureTime, $arrivalTime])
                    ->orWhere(function ($inner) use ($departureTime, $arrivalTime) {
                        $inner->where('departure_time', '<=', $departureTime)
                            ->where('arrival_time', '>=', $arrivalTime);
                    });
            });

        if ($excludeTripId !== null) {
            $query->where('id', '!=', $excludeTripId);
        }

        return $query->exists();
    }

    protected function initializeTripSeats(Trip $trip, Vehicle $vehicle): void
    {
        $seatTemplates = SeatTemplate::where('vehicle_id', $vehicle->id)->get();

        if ($seatTemplates->isNotEmpty()) {
            foreach ($seatTemplates as $tpl) {
                TripSeat::create([
                    'trip_id' => $trip->id,
                    'seat_code' => $tpl->seat_code,
                    'floor' => $tpl->floor,
                    'status' => 'available',
                    'locked_until' => null,
                ]);
            }
            return;
        }

        for ($i = 1; $i <= $vehicle->total_seats; $i++) {
            TripSeat::create([
                'trip_id' => $trip->id,
                'seat_code' => 'G' . sprintf('%02d', $i),
                'floor' => 1,
                'status' => 'available',
                'locked_until' => null,
            ]);
        }
    }
}
