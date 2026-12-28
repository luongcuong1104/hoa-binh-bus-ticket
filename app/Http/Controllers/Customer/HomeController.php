<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * Trang chủ nội bộ (sau đăng nhập) hiển thị lời chào & các chuyến xe đang hoạt động.
     */
    public function dashboard()
    {
        session(['active_workspace' => 'customer']);
        Trip::syncLifecycleStatuses();

        $user = Auth::user();
        $now = Carbon::now();

        $baseQuery = fn () => Booking::with(['trip.route', 'trip.vehicle', 'tickets.tripSeat', 'latestCancellationRequest'])
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('booked_by')->orWhere('booked_by', 'customer');
            })
            ->orderByDesc('id');

        $runningBookings = (clone $baseQuery)()
            ->where('payment_status', 'paid')
            ->whereHas('trip', fn ($q) => $q->where('status', 'departed'))
            ->get();

        $upcomingBookings = (clone $baseQuery)()
            ->where('payment_status', 'paid')
            ->whereHas('trip', fn ($q) => $q->where('status', 'open')->where('departure_time', '>=', $now))
            ->get();

        $pendingBookings = (clone $baseQuery)()
            ->where(function ($q) {
                $q->where('payment_status', 'pending')
                    ->orWhereHas('latestCancellationRequest', fn ($reqQ) => $reqQ->where('status', 'pending'));
            })
            ->get();

        return view('user.dashboard', compact('user', 'runningBookings', 'upcomingBookings', 'pendingBookings'));
    }

    /**
     * Trang chủ Bến xe Khách Hòa Bình.
     */
    public function index()
    {
        Trip::syncLifecycleStatuses();

        $today = Carbon::today();

        $origins = Route::where('status', 1)->distinct()->pluck('origin');
        $destinations = Route::where('status', 1)->distinct()->pluck('destination');
        $routes = Route::where('status', 1)->orderBy('origin')->orderBy('destination')->get();

        $todayTrips = Trip::with(['route', 'vehicle', 'tripSeats'])
            ->where('departure_time', '>', Carbon::now())
            ->where('status', 'open')
            ->orderBy('departure_time', 'asc')
            ->limit(6)
            ->get();

        $popularRoutes = Route::withCount('trips')
            ->where('status', 1)
            ->orderBy('trips_count', 'desc')
            ->limit(6)
            ->get();

        $stats = [
            'total_routes' => Route::where('status', 1)->count(),
            'total_vehicles' => Vehicle::where('status', 1)->count(),
            'total_trips_today' => Trip::whereDate('departure_time', $today)->count(),
            'total_passengers_served' => 125000 + Booking::where('payment_status', 'paid')->count(),
        ];

        $vehicles = Vehicle::where('status', 1)->take(4)->get();

        return view('user.home', compact('origins', 'destinations', 'routes', 'todayTrips', 'popularRoutes', 'stats', 'vehicles'));
    }
}
