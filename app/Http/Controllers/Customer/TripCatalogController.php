<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Route;
use App\Models\Trip;
use App\Services\BookingService;
use App\Services\RouteMapService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TripCatalogController extends Controller
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    /**
     * Trang Đặt vé online (dùng chung luồng tra cứu & chọn chuyến trực quan).
     */
    public function onlineBooking(Request $request)
    {
        return $this->search($request, 'Đặt Vé Online', route('booking.online'), true);
    }

    /**
     * Tra cứu & lọc danh sách chuyến xe.
     */
    public function search(Request $request, string $pageTitle = 'Tìm Kiếm Chuyến Xe', ?string $searchAction = null, bool $showStepProgress = false)
    {
        session(['active_workspace' => 'customer']);
        Trip::syncLifecycleStatuses();

        $routeId = $request->input('route_id');
        $origin = $request->input('origin');
        $destination = $request->input('destination');
        $date = $request->input('date', Carbon::today()->format('Y-m-d'));
        $vehicleType = $request->input('vehicle_type');
        $timeSlot = $request->input('time_slot'); // morning, afternoon, evening
        $sort = $request->input('sort', 'time_asc');

        $this->bookingService->releaseExpiredLockedSeats();

        $query = Trip::with(['route', 'vehicle', 'tripSeats'])
            ->where('status', 'open')
            ->where('departure_time', '>', Carbon::now());

        if ($routeId) {
            $query->where('route_id', $routeId);
        }

        if ($origin) {
            $query->whereHas('route', fn($q) => $q->where('origin', 'like', "%{$origin}%"));
        }

        if ($destination) {
            $query->whereHas('route', fn($q) => $q->where('destination', 'like', "%{$destination}%"));
        }

        if ($date) {
            $query->whereDate('departure_time', $date);
        }

        if ($vehicleType) {
            $query->whereHas('vehicle', fn($q) => $q->where('vehicle_type', 'like', "%{$vehicleType}%"));
        }

        if ($timeSlot === 'morning') {
            $query->whereTime('departure_time', '>=', '00:00:00')->whereTime('departure_time', '<', '12:00:00');
        } elseif ($timeSlot === 'afternoon') {
            $query->whereTime('departure_time', '>=', '12:00:00')->whereTime('departure_time', '<', '18:00:00');
        } elseif ($timeSlot === 'evening') {
            $query->whereTime('departure_time', '>=', '18:00:00')->whereTime('departure_time', '<=', '23:59:59');
        }

        if ($sort === 'price_asc') {
            $query->orderBy('ticket_price', 'asc');
        } elseif ($sort === 'price_desc') {
            $query->orderBy('ticket_price', 'desc');
        } else {
            $query->orderBy('departure_time', 'asc');
        }

        $trips = $query->get();

        $suggestedTrips = collect();
        if ($trips->isEmpty()) {
            $suggestQuery = Trip::with(['route', 'vehicle', 'tripSeats'])
                ->where('status', 'open')
                ->where('departure_time', '>=', Carbon::now());

            if ($routeId) {
                $suggestQuery->where('route_id', $routeId);
            }
            if ($origin) {
                $suggestQuery->whereHas('route', fn($q) => $q->where('origin', 'like', "%{$origin}%"));
            }
            if ($destination) {
                $suggestQuery->whereHas('route', fn($q) => $q->where('destination', 'like', "%{$destination}%"));
            }

            $suggestedTrips = $suggestQuery->orderBy('departure_time', 'asc')->limit(6)->get();
        }

        $routes = Route::where('status', 1)->orderBy('origin')->orderBy('destination')->get();
        $origins = Route::where('status', 1)->distinct()->pluck('origin');
        $destinations = Route::where('status', 1)->distinct()->pluck('destination');

        $mapService = app(RouteMapService::class);
        $tripMapPayloads = $trips
            ->filter(fn ($t) => !empty($t->route))
            ->mapWithKeys(fn ($t) => [$t->id => $mapService->buildTripPayload($t)]);

        $searchAction = $searchAction ?? route('trips.search');

        return view('user.trips.search', compact(
            'trips',
            'tripMapPayloads',
            'suggestedTrips',
            'routes',
            'routeId',
            'origins',
            'destinations',
            'origin',
            'destination',
            'date',
            'vehicleType',
            'timeSlot',
            'sort',
            'pageTitle',
            'searchAction',
            'showStepProgress'
        ));
    }

    /**
     * Chi tiết chuyến xe & Sơ đồ chọn ghế.
     */
    public function show($id)
    {
        session(['active_workspace' => 'customer']);
        $trip = Trip::with(['route', 'vehicle', 'tripSeats'])->find($id);

        if (!$trip) {
            return redirect()->route('trips.search')
                ->with('error', 'Chuyến xe không tồn tại trên hệ thống. Vui lòng chọn chuyến xe khác.');
        }

        if ($trip->status === 'cancelled') {
            return redirect()->route('trips.search', [
                'route_id' => $trip->route_id,
                'date' => Carbon::parse($trip->departure_time)->format('Y-m-d'),
            ])->with('error', 'Chuyến xe này đã bị hủy. Vui lòng chọn chuyến xe khác.');
        }

        if (Carbon::parse($trip->departure_time)->isPast()) {
            return redirect()->route('trips.search', [
                'route_id' => $trip->route_id,
                'date' => Carbon::now()->format('Y-m-d'),
            ])->with('error', 'Chuyến xe này đã qua giờ xuất bến. Vui lòng chọn chuyến xe tiếp theo.');
        }

        $this->bookingService->releaseExpiredLockedSeats((int) $id);

        $trip->load(['tripSeats' => function ($q) {
            $q->orderBy('floor', 'asc')->orderBy('seat_code', 'asc');
        }]);

        return view('user.trips.show', compact('trip'));
    }
}
