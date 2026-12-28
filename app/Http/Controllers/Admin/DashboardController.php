<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Route;
use App\Models\Ticket;
use App\Models\Trip;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    /**
     * Thống kê doanh thu bán vé đa chiều (Ngày, Tháng, Năm, Tuyến đường) & Giao dịch đã thanh toán.
     */
    public function index(Request $request)
    {
        $periodType = $request->input('period_type', 'month');
        $selectedDate = $request->input('date', Carbon::today()->toDateString());
        $selectedMonth = $request->input('month', Carbon::now()->format('Y-m'));
        $selectedYear = $request->input('year', Carbon::now()->year);
        $routeId = $request->input('route_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $bookingQuery = Booking::with(['user', 'trip.route', 'trip.vehicle', 'tickets.tripSeat'])
            ->where('payment_status', 'paid');

        if (!empty($routeId)) {
            $bookingQuery->whereHas('trip', fn($q) => $q->where('route_id', $routeId));
        }

        $filterTitle = '';
        if ($periodType === 'day') {
            $filterDate = !empty($selectedDate) ? Carbon::parse($selectedDate) : Carbon::today();
            $bookingQuery->whereHas('trip', fn($q) => $q->whereDate('departure_time', $filterDate));
            $filterTitle = 'Ngày ' . $filterDate->format('d/m/Y');
        } elseif ($periodType === 'month') {
            $mParts = explode('-', $selectedMonth);
            $y = $mParts[0] ?? Carbon::now()->year;
            $m = $mParts[1] ?? Carbon::now()->month;
            $bookingQuery->whereHas('trip', fn($q) => $q->whereYear('departure_time', $y)->whereMonth('departure_time', $m));
            $filterTitle = 'Tháng ' . $m . '/' . $y;
        } elseif ($periodType === 'year') {
            $y = !empty($selectedYear) ? (int) $selectedYear : Carbon::now()->year;
            $bookingQuery->whereHas('trip', fn($q) => $q->whereYear('departure_time', $y));
            $filterTitle = 'Năm ' . $y;
        } elseif ($periodType === 'custom' && $fromDate && $toDate) {
            $bookingQuery->whereHas('trip', fn($q) => $q->whereBetween('departure_time', [
                Carbon::parse($fromDate)->startOfDay(),
                Carbon::parse($toDate)->endOfDay(),
            ]));
            $filterTitle = 'Từ ' . Carbon::parse($fromDate)->format('d/m/Y') . ' đến ' . Carbon::parse($toDate)->format('d/m/Y');
        } else {
            $now = Carbon::now();
            $bookingQuery->whereHas('trip', fn($q) => $q->whereYear('departure_time', $now->year)->whereMonth('departure_time', $now->month));
            $filterTitle = 'Tháng ' . $now->format('m/Y');
        }

        $bookingActiveAmount = fn ($b) => (float) $b->tickets
            ->where('status', '!=', Ticket::STATUS_CANCELLED)
            ->sum('price');

        $periodBookings = (clone $bookingQuery)->orderBy('id', 'desc')->get();
        $totalPeriodRevenue = (float) $periodBookings->sum($bookingActiveAmount);
        $totalPeriodBookings = $periodBookings->count();
        $totalTicketsSold = $periodBookings->sum(
            fn ($b) => $b->tickets->where('status', '!=', Ticket::STATUS_CANCELLED)->count()
        );

        $revenueByRoute = [];
        foreach ($periodBookings as $b) {
            if ($b->trip && $b->trip->route) {
                $rName = $b->trip->route->origin . ' ➔ ' . $b->trip->route->destination;
                if (!isset($revenueByRoute[$rName])) {
                    $revenueByRoute[$rName] = [
                        'route_name' => $rName,
                        'revenue' => 0,
                        'tickets_count' => 0,
                        'bookings_count' => 0,
                    ];
                }
                $revenueByRoute[$rName]['revenue'] += $bookingActiveAmount($b);
                $revenueByRoute[$rName]['bookings_count'] += 1;
                $revenueByRoute[$rName]['tickets_count'] += $b->tickets->where('status', '!=', Ticket::STATUS_CANCELLED)->count();
            }
        }
        uasort($revenueByRoute, fn($a, $b) => $b['revenue'] <=> $a['revenue']);

        $chartLabels = [];
        $chartData = [];
        if ($periodType === 'month') {
            $mParts = explode('-', $selectedMonth);
            $year = (int) ($mParts[0] ?? Carbon::now()->year);
            $month = (int) ($mParts[1] ?? Carbon::now()->month);
            $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;

            for ($d = 1; $d <= $daysInMonth; $d++) {
                $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
                $chartLabels[] = sprintf('%02d/%02d', $d, $month);

                $dailyRevenue = $periodBookings->filter(function ($b) use ($dateStr) {
                    return $b->trip && $b->trip->departure_time && $b->trip->departure_time->toDateString() === $dateStr;
                })->sum($bookingActiveAmount);

                $chartData[] = (float) $dailyRevenue;
            }
        } elseif ($periodType === 'year') {
            $year = !empty($selectedYear) ? (int) $selectedYear : Carbon::now()->year;
            for ($m = 1; $m <= 12; $m++) {
                $chartLabels[] = 'T' . $m;
                $mRevenue = $periodBookings->filter(function ($b) use ($year, $m) {
                    return $b->trip && $b->trip->departure_time
                        && (int) $b->trip->departure_time->year === $year
                        && (int) $b->trip->departure_time->month === $m;
                })->sum($bookingActiveAmount);

                $chartData[] = (float) $mRevenue;
            }
        } else {
            foreach (array_slice($revenueByRoute, 0, 7) as $rItem) {
                $chartLabels[] = Str::limit($rItem['route_name'], 15);
                $chartData[] = (float) $rItem['revenue'];
            }
        }

        $routes = Route::where('status', 1)->orderBy('origin')->get();

        $overallStats = [
            'total_revenue' => (float) Ticket::where('status', '!=', Ticket::STATUS_CANCELLED)
                ->whereHas('booking', fn($q) => $q->where('payment_status', Booking::STATUS_PAID))
                ->sum('price'),
            'today_revenue' => (float) Ticket::where('status', '!=', Ticket::STATUS_CANCELLED)
                ->whereHas('booking', fn($q) => $q->where('payment_status', Booking::STATUS_PAID)
                    ->whereHas('trip', fn($t) => $t->whereDate('departure_time', Carbon::today())))
                ->sum('price'),
            'total_bookings' => Booking::count(),
            'today_bookings' => Booking::whereHas('trip', fn($t) => $t->whereDate('departure_time', Carbon::today()))->count(),
            'total_trips' => Trip::count(),
            'total_routes' => $routes->count(),
            'total_vehicles' => Vehicle::where('status', 1)->count(),
        ];

        return view('admin.dashboard', compact(
            'periodType',
            'selectedDate',
            'selectedMonth',
            'selectedYear',
            'routeId',
            'fromDate',
            'toDate',
            'filterTitle',
            'periodBookings',
            'totalPeriodRevenue',
            'totalPeriodBookings',
            'totalTicketsSold',
            'revenueByRoute',
            'chartLabels',
            'chartData',
            'routes',
            'overallStats'
        ));
    }
}
