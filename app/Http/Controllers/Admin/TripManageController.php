<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use App\Models\SeatTemplate;
use App\Models\Trip;
use App\Models\TripSeat;
use App\Models\Vehicle;
use App\Services\RouteMapService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class TripManageController extends Controller
{
    /**
     * Danh sách lịch trình chuyến xe.
     */
    public function index(Request $request)
    {
        Trip::syncLifecycleStatuses(true);

        $search = $request->input('search');
        $routeId = $request->input('route_id');
        $status = $request->input('status');
        $date = $request->input('date');

        $baseQuery = Trip::query();

        if ($search) {
            $baseQuery->where(function ($outer) use ($search) {
                $outer->whereHas('route', function ($q) use ($search) {
                    $q->where('origin', 'like', "%{$search}%")
                        ->orWhere('destination', 'like', "%{$search}%");
                })->orWhereHas('vehicle', function ($q) use ($search) {
                    $q->where('license_plate', 'like', "%{$search}%");
                });
            });
        }

        if ($routeId) {
            $baseQuery->where('route_id', $routeId);
        }

        if ($status) {
            $baseQuery->where('status', $status);
        }

        if ($date) {
            $baseQuery->whereDate('departure_time', $date);
        }

        $totalTripsCount = (clone $baseQuery)->count();

        $allMatching = (clone $baseQuery)
            ->with(['route', 'vehicle'])
            ->orderBy('departure_time', 'asc')
            ->get(['id', 'route_id', 'vehicle_id', 'departure_time', 'arrival_time', 'ticket_price', 'status']);

        $groups = $allMatching
            ->groupBy(fn ($t) => $t->route_id . '|' . $t->vehicle_id . '|' . $t->departure_time->format('H:i'))
            ->map(function ($items, $key) {
                $first = $items->first();
                $last = $items->last();
                $minDate = $items->min(fn ($t) => $t->departure_time->format('Y-m-d'));
                $maxDate = $items->max(fn ($t) => $t->departure_time->format('Y-m-d'));

                $repTrip = $items->firstWhere('status', 'departed')
                    ?? $items->first(fn ($t) => $t->status === 'open' && $t->departure_time->gte(Carbon::now()))
                    ?? $last;

                return (object) [
                    'key' => $key,
                    'route_id' => $first->route_id,
                    'vehicle_id' => $first->vehicle_id,
                    'route' => $first->route,
                    'vehicle' => $first->vehicle,
                    'representative_trip' => $repTrip,
                    'departure_clock' => $first->departure_time->format('H:i'),
                    'arrival_clock' => $first->arrival_time->format('H:i'),
                    'ticket_price' => $last->ticket_price,
                    'total_days' => $items->count(),
                    'open_days' => $items->where('status', 'open')->count(),
                    'cancelled_days' => $items->where('status', 'cancelled')->count(),
                    'min_date' => $minDate,
                    'max_date' => $maxDate,
                    'min_date_human' => Carbon::parse($minDate)->format('d/m/Y'),
                    'max_date_human' => Carbon::parse($maxDate)->format('d/m/Y'),
                ];
            })
            ->values();

        $perPage = 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $groupPaginator = new LengthAwarePaginator(
            $groups->forPage($currentPage, $perPage)->values(),
            $groups->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $routes = Route::where('status', 1)->orderBy('origin')->get();
        $vehicles = Vehicle::where('status', 1)->orderBy('license_plate')->get();

        $mapService = app(RouteMapService::class);
        $tripGroupMapPayloads = collect($groupPaginator->items())
            ->filter(fn ($g) => !empty($g->representative_trip) && !empty($g->route))
            ->mapWithKeys(fn ($g) => [$g->key => $mapService->buildTripPayload($g->representative_trip)]);

        return view('admin.trips.index', compact(
            'groupPaginator',
            'tripGroupMapPayloads',
            'totalTripsCount',
            'routes',
            'vehicles',
            'search',
            'routeId',
            'status',
            'date'
        ));
    }

    /**
     * Tải danh sách từng ngày của 1 nhóm chuyến (cùng tuyến + xe + giờ khởi hành).
     */
    public function groupDays(Request $request)
    {
        $request->validate([
            'route_id' => 'required|integer',
            'vehicle_id' => 'required|integer',
            'departure_clock' => 'required|date_format:H:i',
            'status' => 'nullable|string',
            'date' => 'nullable|date',
        ]);

        $query = Trip::with(['route', 'vehicle'])
            ->withCount([
                'tripSeats',
                'tripSeats as available_seats_count' => fn ($q) => $q->where('status', 'available'),
                'tripSeats as booked_seats_count' => fn ($q) => $q->whereIn('status', ['booked', 'locked']),
                'bookings as active_bookings_count' => fn ($q) => $q->whereIn('payment_status', ['paid', 'pending']),
            ])
            ->where('route_id', $request->route_id)
            ->where('vehicle_id', $request->vehicle_id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date')) {
            $query->whereDate('departure_time', $request->date);
        }

        $clock = $request->departure_clock;
        $allForClock = $query
            ->orderByRaw('CASE WHEN DATE(departure_time) >= CURRENT_DATE THEN 0 ELSE 1 END, departure_time ASC')
            ->get()
            ->filter(fn ($t) => $t->departure_time->format('H:i') === $clock)
            ->values();

        $perPage = 20;
        $page = max((int) $request->input('page', 1), 1);
        $slice = $allForClock->forPage($page, $perPage)->values();

        $mapService = app(RouteMapService::class);

        $items = $slice->map(function ($t) use ($mapService) {
            $totalSeats = max((int) ($t->trip_seats_count ?? 0), 1);
            $availableCount = (int) ($t->available_seats_count ?? 0);
            $bookedCount = (int) ($t->booked_seats_count ?? 0);
            $fillPercent = round((($totalSeats - $availableCount) / $totalSeats) * 100);
            $hasBookings = $bookedCount > 0 || ((int) ($t->active_bookings_count ?? 0)) > 0;

            return [
                'id' => $t->id,
                'route_id' => $t->route_id,
                'route_name' => $t->route->origin . ' ➔ ' . $t->route->destination,
                'vehicle_id' => $t->vehicle_id,
                'vehicle_name' => $t->vehicle->license_plate . ' (' . $t->vehicle->vehicle_type . ')',
                'vehicle_plate' => $t->vehicle->license_plate,
                'departure_time_formatted' => $t->departure_time->format('Y-m-d\TH:i'),
                'departure_time_human' => $t->departure_time->format('H:i - d/m/Y'),
                'arrival_time_formatted' => $t->arrival_time->format('Y-m-d\TH:i'),
                'ticket_price' => (float) $t->ticket_price,
                'ticket_price_formatted' => number_format($t->ticket_price, 0, ',', '.') . 'đ',
                'status' => $t->status,
                'has_bookings' => $hasBookings,
                'booked_count' => $bookedCount,
                'total_seats' => $totalSeats,
                'available_seats_count' => $availableCount,
                'fill_percent' => $fillPercent,
                'date_label' => $t->departure_time->format('d/m/Y'),
                'weekday_label' => ucfirst($t->departure_time->copy()->locale('vi')->dayName),
                'dep_clock' => $t->departure_time->format('H:i'),
                'arr_clock' => $t->arrival_time->format('H:i'),
                'map_payload' => $t->route ? $mapService->buildTripPayload($t) : null,
            ];
        });

        return response()->json([
            'items' => $items,
            'total' => $allForClock->count(),
            'has_more' => ($page * $perPage) < $allForClock->count(),
            'next_page' => $page + 1,
        ]);
    }

    /**
     * Kiểm tra danh sách xe bị trùng lịch trong khung giờ & ngày/khoảng ngày đang chọn.
     */
    public function checkAvailableVehicles(Request $request)
    {
        $mode = $request->input('schedule_mode', 'single');
        $route = $request->filled('route_id') ? Route::find($request->route_id) : null;
        $duration = (int) ($route?->duration_minutes ?? 120);

        $slots = [];

        try {
            if ($mode === 'range') {
                if (!$request->filled('start_date') || !$request->filled('end_date') || !$request->filled('departure_clock')) {
                    return response()->json(['busy' => (object) []]);
                }
                $startDate = Carbon::parse($request->start_date)->startOfDay();
                $endDate = Carbon::parse($request->end_date)->startOfDay();
                if ($endDate->lt($startDate) || ($startDate->diffInDays($endDate) + 1) > 730) {
                    return response()->json(['busy' => (object) []]);
                }

                $cur = $startDate->copy();
                while ($cur->lte($endDate)) {
                    $dep = Carbon::parse($cur->format('Y-m-d') . ' ' . $request->departure_clock);
                    if ($request->filled('arrival_clock')) {
                        $arr = Carbon::parse($cur->format('Y-m-d') . ' ' . $request->arrival_clock);
                        if ($arr->lte($dep)) {
                            $arr->addDay();
                        }
                    } else {
                        $arr = $dep->copy()->addMinutes($duration);
                    }
                    $slots[] = [$dep, $arr];
                    $cur->addDay();
                }
            } else {
                if (!$request->filled('single_date') || !$request->filled('single_clock')) {
                    return response()->json(['busy' => (object) []]);
                }
                $dep = Carbon::parse($request->single_date . ' ' . $request->single_clock);
                if ($request->filled('single_arrival_clock')) {
                    $arr = Carbon::parse($request->single_date . ' ' . $request->single_arrival_clock);
                    if ($arr->lte($dep)) {
                        $arr->addDay();
                    }
                } else {
                    $arr = $dep->copy()->addMinutes($duration);
                }
                $slots[] = [$dep, $arr];
            }
        } catch (\Throwable $e) {
            return response()->json(['busy' => (object) []]);
        }

        if (empty($slots)) {
            return response()->json(['busy' => (object) []]);
        }

        $minDep = $slots[0][0]->copy()->subDay();
        $maxArr = end($slots)[1]->copy()->addDay();

        $existingByVehicle = Trip::with('route:id,origin,destination')
            ->where('status', '!=', 'cancelled')
            ->where('arrival_time', '>=', $minDep)
            ->where('departure_time', '<=', $maxArr)
            ->get(['id', 'route_id', 'vehicle_id', 'departure_time', 'arrival_time'])
            ->groupBy('vehicle_id');

        $busy = [];
        foreach ($existingByVehicle as $vehicleId => $trips) {
            $conflictDates = [];
            $firstIssue = null;
            foreach ($slots as [$dep, $arr]) {
                $issue = $this->findVehicleScheduleIssue($trips, $route, $dep, $arr);
                if ($issue !== null) {
                    $conflictDates[] = $dep->format('d/m');
                    if ($firstIssue === null) {
                        $firstIssue = $issue;
                    }
                }
            }

            if (!empty($conflictDates)) {
                $count = count($conflictDates);
                $label = $mode === 'single'
                    ? $firstIssue
                    : "{$firstIssue} ({$count} ngày)";
                $busy[(string) $vehicleId] = [
                    'count' => $count,
                    'label' => $label,
                ];
            }
        }

        return response()->json(['busy' => (object) $busy]);
    }

    /**
     * Thêm chuyến xe mới (1 ngày hoặc định kỳ theo khoảng ngày) & tự động sinh danh sách ghế.
     */
    public function store(Request $request)
    {
        $scheduleMode = $request->input('schedule_mode', 'single');

        if ($scheduleMode === 'range') {
            $request->validate([
                'route_id' => 'required|exists:routes,id',
                'vehicle_id' => 'required|exists:vehicles,id',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after_or_equal:start_date',
                'departure_clock' => 'required|date_format:H:i',
                'arrival_clock' => 'nullable|date_format:H:i',
                'ticket_price' => 'required|numeric|min:0',
                'status' => 'nullable|in:open,departed,cancelled',
            ], [
                'route_id.required' => 'Vui lòng chọn tuyến đường.',
                'vehicle_id.required' => 'Vui lòng chọn xe khách.',
                'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
                'start_date.after_or_equal' => 'Ngày bắt đầu phải từ hôm nay trở đi.',
                'end_date.required' => 'Vui lòng chọn ngày kết thúc.',
                'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
                'departure_clock.required' => 'Vui lòng nhập giờ xuất bến mỗi ngày.',
                'departure_clock.date_format' => 'Giờ xuất bến không đúng định dạng (HH:MM).',
                'arrival_clock.date_format' => 'Giờ đến dự kiến không đúng định dạng (HH:MM).',
                'ticket_price.required' => 'Vui lòng nhập giá vé.',
            ]);

            $route = Route::findOrFail($request->route_id);
            $vehicle = Vehicle::findOrFail($request->vehicle_id);

            if ((int) $vehicle->status !== 1) {
                return back()->withInput()->with('error', 'Xe đang tạm ngưng hoạt động!');
            }

            $startDate = Carbon::parse($request->start_date)->startOfDay();
            $endDate = Carbon::parse($request->end_date)->startOfDay();

            $totalDays = $startDate->diffInDays($endDate) + 1;
            if ($totalDays > 730) {
                return back()->withInput()->with('error', 'Chỉ được tạo lịch định kỳ tối đa 730 ngày cho mỗi lần thao tác!');
            }

            $rangeMinDep = $startDate->copy()->startOfDay();
            $rangeMaxArr = $endDate->copy()->addDays(2)->endOfDay();
            $existingTrips = Trip::with('route:id,origin,destination')
                ->where('vehicle_id', $vehicle->id)
                ->where('status', '!=', 'cancelled')
                ->where('arrival_time', '>=', $rangeMinDep)
                ->where('departure_time', '<=', $rangeMaxArr)
                ->get(['id', 'route_id', 'vehicle_id', 'departure_time', 'arrival_time']);

            $slotsToCreate = [];
            $conflictDates = [];
            $now = Carbon::now();
            $currentDate = $startDate->copy();

            while ($currentDate->lte($endDate)) {
                $depTime = Carbon::parse($currentDate->format('Y-m-d') . ' ' . $request->departure_clock);

                if ($depTime->lte($now)) {
                    $currentDate->addDay();
                    continue;
                }

                if ($request->filled('arrival_clock')) {
                    $arrTime = Carbon::parse($currentDate->format('Y-m-d') . ' ' . $request->arrival_clock);
                    if ($arrTime->lte($depTime)) {
                        $arrTime->addDay();
                    }
                } else {
                    $arrTime = $depTime->copy()->addMinutes($route->duration_minutes ?? 120);
                }

                $issue = $this->findVehicleScheduleIssue($existingTrips, $route, $depTime, $arrTime);

                if ($issue !== null) {
                    $conflictDates[] = $currentDate->format('d/m/Y');
                } else {
                    $slotsToCreate[] = [$depTime, $arrTime];
                }

                $currentDate->addDay();
            }

            if (empty($slotsToCreate)) {
                $reason = !empty($conflictDates)
                    ? 'Tất cả các ngày đã chọn đều bị trùng lịch xe (' . implode(', ', array_slice($conflictDates, 0, 5)) . ').'
                    : 'Không có chuyến nào hợp lệ vì giờ xuất bến đã qua.';
                return back()->withInput()->with('error', $reason);
            }

            $seatBlueprint = $this->getSeatBlueprint($vehicle);

            return DB::transaction(function () use ($request, $slotsToCreate, $vehicle, $startDate, $endDate, $conflictDates, $seatBlueprint) {
                $seatRows = [];

                foreach ($slotsToCreate as [$depTime, $arrTime]) {
                    $trip = Trip::create([
                        'route_id' => $request->route_id,
                        'vehicle_id' => $vehicle->id,
                        'departure_time' => $depTime,
                        'arrival_time' => $arrTime,
                        'ticket_price' => $request->ticket_price,
                        'status' => $request->status ?: 'open',
                    ]);

                    foreach ($seatBlueprint as $seat) {
                        $seatRows[] = [
                            'trip_id' => $trip->id,
                            'seat_code' => $seat['seat_code'],
                            'floor' => $seat['floor'],
                            'status' => 'available',
                            'locked_until' => null,
                        ];
                    }

                    if (count($seatRows) >= 100) {
                        foreach (array_chunk($seatRows, 100) as $chunk) {
                            TripSeat::insert($chunk);
                        }
                        $seatRows = [];
                    }
                }

                if (!empty($seatRows)) {
                    foreach (array_chunk($seatRows, 100) as $chunk) {
                        TripSeat::insert($chunk);
                    }
                }

                $count = count($slotsToCreate);
                $message = "Đã tạo thành công {$count} chuyến xe từ {$startDate->format('d/m/Y')} đến {$endDate->format('d/m/Y')}!";
                if (!empty($conflictDates)) {
                    $preview = implode(', ', array_slice($conflictDates, 0, 5)) . (count($conflictDates) > 5 ? '...' : '');
                    $message .= ' (Bỏ qua ' . count($conflictDates) . " ngày trùng lịch xe: {$preview})";
                }

                return back()->with('success', $message);
            });
        }

        if ($request->filled('single_date') || $request->filled('single_clock')) {
            $request->validate([
                'route_id' => 'required|exists:routes,id',
                'vehicle_id' => 'required|exists:vehicles,id',
                'single_date' => 'required|date|after_or_equal:today',
                'single_clock' => 'required|date_format:H:i',
                'single_arrival_clock' => 'nullable|date_format:H:i',
                'ticket_price' => 'required|numeric|min:0',
                'status' => 'nullable|in:open,departed,cancelled',
            ], [
                'route_id.required' => 'Vui lòng chọn tuyến đường.',
                'vehicle_id.required' => 'Vui lòng chọn xe khách.',
                'single_date.required' => 'Vui lòng chọn ngày khởi hành.',
                'single_date.after_or_equal' => 'Ngày khởi hành phải từ hôm nay trở đi.',
                'single_clock.required' => 'Vui lòng chọn giờ khởi hành.',
                'single_clock.date_format' => 'Giờ khởi hành không đúng định dạng (HH:MM).',
                'single_arrival_clock.date_format' => 'Giờ cập bến dự kiến không đúng định dạng (HH:MM).',
                'ticket_price.required' => 'Vui lòng nhập giá vé.',
            ]);

            $departureTime = Carbon::parse($request->single_date . ' ' . $request->single_clock);
            if ($departureTime->lte(Carbon::now())) {
                return back()->withInput()->with('error', 'Thời gian khởi hành phải từ thời điểm hiện tại trở đi.');
            }
        } else {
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

            $departureTime = Carbon::parse($request->departure_time);
        }

        $route = Route::findOrFail($request->route_id);
        $vehicle = Vehicle::findOrFail($request->vehicle_id);

        if ((int) $vehicle->status !== 1) {
            return back()->withInput()->with('error', 'Xe đang tạm ngưng hoạt động!');
        }

        if ($request->filled('single_arrival_clock')) {
            $arrivalTime = Carbon::parse($departureTime->format('Y-m-d') . ' ' . $request->single_arrival_clock);
            if ($arrivalTime->lte($departureTime)) {
                $arrivalTime->addDay();
            }
        } elseif ($request->filled('arrival_time')) {
            $arrivalTime = Carbon::parse($request->arrival_time);
        } else {
            $arrivalTime = $departureTime->copy()->addMinutes($route->duration_minutes ?? 120);
        }

        $sameDayTrips = Trip::with('route:id,origin,destination')
            ->where('vehicle_id', $vehicle->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('departure_time', [$departureTime->copy()->subDay(), $arrivalTime->copy()->addDay()])
            ->get(['id', 'route_id', 'vehicle_id', 'departure_time', 'arrival_time']);

        $issue = $this->findVehicleScheduleIssue($sameDayTrips, $route, $departureTime, $arrivalTime);
        if ($issue !== null) {
            return back()->withInput()->with('error', $issue . '!');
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
            'status' => 'required|in:open,departed,completed,cancelled',
        ]);

        $route = Route::findOrFail($request->route_id);
        $vehicle = Vehicle::findOrFail($request->vehicle_id);
        $departureTime = Carbon::parse($request->departure_time);
        $arrivalTime = Carbon::parse($request->arrival_time);

        $nearbyTrips = Trip::with('route:id,origin,destination')
            ->where('vehicle_id', $vehicle->id)
            ->where('status', '!=', 'cancelled')
            ->where('id', '!=', $trip->id)
            ->whereBetween('departure_time', [$departureTime->copy()->subDay(), $arrivalTime->copy()->addDay()])
            ->get(['id', 'route_id', 'vehicle_id', 'departure_time', 'arrival_time']);

        $issue = $this->findVehicleScheduleIssue($nearbyTrips, $route, $departureTime, $arrivalTime);
        if ($issue !== null) {
            return back()->withInput()->with('error', $issue . '!');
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

    /**
     * Ngừng chạy (hủy hoặc xóa) hàng loạt chuyến xe theo khoảng ngày (ví dụ dịp lễ/Tết).
     * Chỉ áp dụng cho các chuyến chưa có khách đặt/giữ chỗ để đảm bảo an toàn dữ liệu vé.
     */
    public function bulkAction(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'route_id' => 'nullable|exists:routes,id',
            'vehicle_id' => 'nullable|exists:vehicles,id',
            'departure_clock' => 'nullable|date_format:H:i',
            'action_type' => 'required|in:cancel,delete',
        ], [
            'start_date.required' => 'Vui lòng chọn ngày bắt đầu.',
            'end_date.required' => 'Vui lòng chọn ngày kết thúc.',
            'end_date.after_or_equal' => 'Ngày kết thúc phải lớn hơn hoặc bằng ngày bắt đầu.',
            'departure_clock.date_format' => 'Giờ khởi hành không đúng định dạng (HH:MM).',
            'action_type.required' => 'Vui lòng chọn hình thức xử lý.',
        ]);

        $startDate = Carbon::parse($request->start_date)->startOfDay();
        $endDate = Carbon::parse($request->end_date)->endOfDay();
        $actionType = $request->input('action_type');
        $departureClock = $request->input('departure_clock');

        $query = Trip::query()
            ->whereBetween('departure_time', [$startDate, $endDate])
            ->withExists([
                'bookings as has_active_booking' => fn ($q) => $q->whereIn('payment_status', ['paid', 'pending']),
                'tripSeats as has_reserved_seat' => fn ($q) => $q->whereIn('status', ['booked', 'locked']),
            ]);

        if ($actionType === 'cancel') {
            $query->where('status', 'open');
        } else {
            $query->whereNotIn('status', ['departed', 'completed']);
        }

        if ($request->filled('route_id')) {
            $query->where('route_id', $request->route_id);
        }
        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        $candidates = $query->get(['id', 'departure_time']);

        if (!empty($departureClock)) {
            $candidates = $candidates->filter(
                fn ($t) => Carbon::parse($t->departure_time)->format('H:i') === $departureClock
            )->values();
        }

        if ($candidates->isEmpty()) {
            return back()->with('error', 'Không tìm thấy chuyến xe phù hợp trong khoảng ngày đã chọn.');
        }

        $eligibleIds = [];
        $skippedCount = 0;

        foreach ($candidates as $trip) {
            if ($trip->has_active_booking || $trip->has_reserved_seat) {
                $skippedCount++;
            } else {
                $eligibleIds[] = $trip->id;
            }
        }

        if (empty($eligibleIds)) {
            return back()->with('error', "Không thể ngừng chạy vì tất cả {$skippedCount} chuyến trong khoảng ngày này đều đã có khách đặt/giữ chỗ.");
        }

        return DB::transaction(function () use ($eligibleIds, $skippedCount, $actionType, $startDate, $endDate) {
            $count = count($eligibleIds);

            if ($actionType === 'cancel') {
                foreach (array_chunk($eligibleIds, 500) as $chunk) {
                    Trip::whereIn('id', $chunk)->update(['status' => 'cancelled']);
                }
                $verb = 'hủy';
            } else {
                foreach (array_chunk($eligibleIds, 500) as $chunk) {
                    TripSeat::whereIn('trip_id', $chunk)->delete();
                    \App\Models\Booking::whereIn('trip_id', $chunk)->delete();
                    Trip::whereIn('id', $chunk)->delete();
                }
                $verb = 'xóa';
            }

            $message = "Đã {$verb} hàng loạt {$count} chuyến xe từ {$startDate->format('d/m/Y')} đến {$endDate->format('d/m/Y')}.";
            if ($skippedCount > 0) {
                $message .= " (Giữ nguyên {$skippedCount} chuyến đã có khách đặt vé)";
            }

            return back()->with('success', $message);
        });
    }

    /**
     * Kiểm tra cả trùng khung giờ lẫn tính liên tục vị trí bến của xe trong ngày.
     */
    protected function findVehicleScheduleIssue($vehicleTrips, ?Route $route, Carbon $depTime, Carbon $arrTime): ?string
    {
        $overlap = $vehicleTrips->contains(fn ($t) => $t->departure_time < $arrTime && $t->arrival_time > $depTime);
        if ($overlap) {
            return 'Xe đã trùng lịch chạy';
        }

        if ($route) {
            $newOrigin = mb_strtolower(trim($route->origin));
            $newDest = mb_strtolower(trim($route->destination));

            $lastTrip = $vehicleTrips
                ->filter(fn ($t) => $t->arrival_time->lte($depTime) && $t->arrival_time->isSameDay($depTime))
                ->sortByDesc('arrival_time')
                ->first();

            if ($lastTrip && $lastTrip->route) {
                $lastDest = mb_strtolower(trim($lastTrip->route->destination));
                if ($lastDest !== $newOrigin) {
                    return "Xe đang ở {$lastTrip->route->destination}";
                }
            }

            $nextTrip = $vehicleTrips
                ->filter(fn ($t) => $t->departure_time->gte($arrTime) && $t->departure_time->isSameDay($arrTime))
                ->sortBy('departure_time')
                ->first();

            if ($nextTrip && $nextTrip->route) {
                $nextOrigin = mb_strtolower(trim($nextTrip->route->origin));
                if ($newDest !== $nextOrigin) {
                    return "Xe phải đón khách ở {$nextTrip->route->origin}";
                }
            }
        }

        return null;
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

    /**
     * Lấy danh sách mã ghế mẫu của xe để dùng cho batch insert.
     */
    protected function getSeatBlueprint(Vehicle $vehicle): array
    {
        $seatTemplates = SeatTemplate::where('vehicle_id', $vehicle->id)->get(['seat_code', 'floor']);

        if ($seatTemplates->isNotEmpty()) {
            return $seatTemplates->map(fn ($tpl) => [
                'seat_code' => $tpl->seat_code,
                'floor' => $tpl->floor,
            ])->all();
        }

        $blueprint = [];
        for ($i = 1; $i <= $vehicle->total_seats; $i++) {
            $blueprint[] = [
                'seat_code' => 'G' . sprintf('%02d', $i),
                'floor' => 1,
            ];
        }

        return $blueprint;
    }

    protected function initializeTripSeats(Trip $trip, Vehicle $vehicle): void
    {
        $rows = array_map(fn ($seat) => [
            'trip_id' => $trip->id,
            'seat_code' => $seat['seat_code'],
            'floor' => $seat['floor'],
            'status' => 'available',
            'locked_until' => null,
        ], $this->getSeatBlueprint($vehicle));

        foreach (array_chunk($rows, 100) as $chunk) {
            TripSeat::insert($chunk);
        }
    }
}
