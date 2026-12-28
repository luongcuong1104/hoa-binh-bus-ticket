<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Booking;
use App\Models\Trip;
use App\Services\RouteMapService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Trang danh sách thông báo của người dùng hiện tại (Admin hoặc Khách hàng).
     */
    public function index(Request $request)
    {
        Trip::syncLifecycleStatuses();

        $userId = Auth::id();
        $filter = $request->query('filter', 'all');

        $query = AppNotification::where('user_id', $userId);
        if ($filter === 'unread') {
            $query->where('is_read', false);
        }

        $notifications = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $unreadCount = AppNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();

        $notificationPayloads = $this->buildPayloadsCollection($notifications->getCollection())
            ->keyBy('id');

        return view('notifications.index', compact('notifications', 'unreadCount', 'filter', 'notificationPayloads'));
    }

    /**
     * API JSON trả về số lượng chưa đọc và 10 thông báo mới nhất cho chuông thông báo.
     */
    public function latest()
    {
        Trip::syncLifecycleStatuses();

        $userId = Auth::id();
        $unreadCount = AppNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();

        $rawItems = AppNotification::where('user_id', $userId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $items = $this->buildPayloadsCollection($rawItems)->values();

        return response()->json([
            'unread_count' => $unreadCount,
            'items' => $items,
        ]);
    }

    /**
     * Đánh dấu 1 thông báo là đã đọc (chống IDOR: chỉ chủ sở hữu được thao tác).
     */
    public function markRead(Request $request, int $id)
    {
        $notification = AppNotification::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        if (!$notification->is_read) {
            $notification->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);
        }

        if ($request->wantsJson()) {
            $unreadCount = AppNotification::where('user_id', Auth::id())
                ->where('is_read', false)
                ->count();
            return response()->json(['ok' => true, 'unread_count' => $unreadCount]);
        }

        if ($notification->link_url) {
            return redirect($notification->link_url);
        }

        return back();
    }

    /**
     * Đánh dấu toàn bộ thông báo của người dùng là đã đọc.
     */
    public function markAllRead(Request $request)
    {
        AppNotification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);

        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'unread_count' => 0]);
        }

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }

    /**
     * Chuẩn hóa danh sách thông báo kèm dữ liệu hành trình chuyến xe (trip_summary) để hiển thị modal & bản đồ.
     */
    private function buildPayloadsCollection(Collection $notifications): Collection
    {
        $tripIds = $notifications
            ->map(fn (AppNotification $n) => data_get($n->data, 'trip_id'))
            ->filter()
            ->unique()
            ->values();

        $bookingIds = $notifications
            ->map(fn (AppNotification $n) => data_get($n->data, 'booking_id'))
            ->filter()
            ->unique()
            ->values();

        $tripsById = $tripIds->isNotEmpty()
            ? Trip::with(['route', 'vehicle'])->whereIn('id', $tripIds)->get()->keyBy('id')
            : collect();

        $bookingsById = $bookingIds->isNotEmpty()
            ? Booking::with(['trip.route', 'trip.vehicle'])->whereIn('id', $bookingIds)->get()->keyBy('id')
            : collect();

        $stations = []; // kept out; delegated to RouteMapService
        $mapService = app(RouteMapService::class);

        return $notifications->map(function (AppNotification $n) use ($tripsById, $bookingsById, $mapService) {
            $data = is_array($n->data) ? $n->data : [];
            $tripId = $data['trip_id'] ?? null;
            $bookingId = $data['booking_id'] ?? null;

            $booking = $bookingId ? $bookingsById->get($bookingId) : null;
            $trip = $tripId ? $tripsById->get($tripId) : $booking?->trip;

            $tripSummary = null;
            if ($trip && $trip->route) {
                $tripSummary = $mapService->buildTripPayload($trip, $data['booking_code'] ?? $booking?->booking_code);
            }

            return [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'message' => $n->message,
                'link_url' => $n->link_url,
                'is_read' => (bool) $n->is_read,
                'time_human' => $n->created_at ? $n->created_at->diffForHumans() : '',
                'created_at_formatted' => $n->created_at ? $n->created_at->format('H:i d/m/Y') : '',
                'trip_summary' => $tripSummary,
            ];
        });
    }

    /**
     * API trả về tọa độ đường bộ thực tế (OSRM có cache 30 ngày, fallback A-B) cho bản đồ MapLibre GL.
     */
    public function roadGeometry(Request $request, RouteMapService $mapService)
    {
        $validated = $request->validate([
            'orig_lat' => ['required', 'numeric', 'between:-90,90'],
            'orig_lng' => ['required', 'numeric', 'between:-180,180'],
            'dest_lat' => ['required', 'numeric', 'between:-90,90'],
            'dest_lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $coordinates = $mapService->getRoadGeometry(
            (float) $validated['orig_lat'],
            (float) $validated['orig_lng'],
            (float) $validated['dest_lat'],
            (float) $validated['dest_lng']
        );

        return response()->json([
            'coordinates' => $coordinates,
        ]);
    }
}
