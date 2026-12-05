<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\Carbon;

class HomeController extends Controller
{
    /**
     * Trang chủ Bến xe Khách Hòa Bình.
     */
    public function index()
    {
        $today = Carbon::today();

        $origins = Route::where('status', 1)->distinct()->pluck('origin');
        $destinations = Route::where('status', 1)->distinct()->pluck('destination');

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

        return view('user.home', compact('origins', 'destinations', 'todayTrips', 'popularRoutes', 'stats', 'vehicles'));
    }
}
