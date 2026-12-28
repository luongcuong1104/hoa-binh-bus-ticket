<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Route;
use App\Services\RouteMapService;
use Illuminate\Http\Request;

class RouteManageController extends Controller
{
    /**
     * Danh sách tuyến đường.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');

        $query = Route::withCount('trips');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('origin', 'like', "%{$search}%")
                    ->orWhere('destination', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('status', (int) $status);
        }

        $routes = $query->orderBy('origin', 'asc')->paginate(12)->withQueryString();

        $mapService = app(RouteMapService::class);
        $routeMapPayloads = $routes->getCollection()
            ->mapWithKeys(fn (Route $r) => [$r->id => $mapService->buildRoutePayload($r)]);

        return view('admin.routes.index', compact('routes', 'search', 'status', 'routeMapPayloads'));
    }

    /**
     * Thêm mới tuyến đường.
     */
    public function store(Request $request)
    {
        $request->validate([
            'origin' => 'required|string|max:100',
            'destination' => 'required|string|max:100',
            'distance_km' => 'required|integer|min:1',
            'duration_minutes' => 'required|integer|min:1',
            'base_price' => 'required|numeric|min:0',
            'status' => 'required|in:0,1',
        ]);

        $origin = trim($request->origin);
        $destination = trim($request->destination);

        if (mb_strtolower($origin) === mb_strtolower($destination)) {
            return back()->withInput()->with('error', 'Điểm đi và điểm đến không được trùng nhau.');
        }

        $exists = Route::whereRaw('LOWER(TRIM(origin)) = ? AND LOWER(TRIM(destination)) = ?', [
            mb_strtolower($origin),
            mb_strtolower($destination),
        ])->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Tuyến đường này đã tồn tại!');
        }

        $route = Route::create([
            'origin' => $origin,
            'destination' => $destination,
            'distance_km' => $request->distance_km,
            'duration_minutes' => $request->duration_minutes,
            'base_price' => $request->base_price,
            'status' => $request->status,
        ]);

        app(RouteMapService::class)->syncRoutePathCoordinates($route);

        return back()->with('success', 'Thêm tuyến đường thành công!');
    }

    /**
     * Cập nhật tuyến đường.
     */
    public function update(Request $request, $id)
    {
        $route = Route::findOrFail($id);

        $request->validate([
            'origin' => 'required|string|max:100',
            'destination' => 'required|string|max:100',
            'distance_km' => 'required|integer|min:1',
            'duration_minutes' => 'required|integer|min:1',
            'base_price' => 'required|numeric|min:0',
            'status' => 'required|in:0,1',
        ]);

        $origin = trim($request->origin);
        $destination = trim($request->destination);

        if (mb_strtolower($origin) === mb_strtolower($destination)) {
            return back()->withInput()->with('error', 'Điểm đi và điểm đến không được trùng nhau.');
        }

        $duplicate = Route::where('id', '!=', $id)
            ->whereRaw('LOWER(TRIM(origin)) = ? AND LOWER(TRIM(destination)) = ?', [
                mb_strtolower($origin),
                mb_strtolower($destination),
            ])
            ->exists();

        if ($duplicate) {
            return back()->withInput()->with('error', 'Tuyến đường này đã tồn tại!');
        }

        $endpointsChanged = $route->origin !== $origin
            || $route->destination !== $destination
            || empty($route->path_coordinates);

        $route->update([
            'origin' => $origin,
            'destination' => $destination,
            'distance_km' => $request->distance_km,
            'duration_minutes' => $request->duration_minutes,
            'base_price' => $request->base_price,
            'status' => $request->status,
        ]);

        if ($endpointsChanged) {
            app(RouteMapService::class)->syncRoutePathCoordinates($route, true);
        }

        return back()->with('success', 'Cập nhật tuyến đường thành công!');
    }

    /**
     * Xóa tuyến đường nếu chưa có chuyến xe liên kết.
     */
    public function destroy($id)
    {
        $route = Route::findOrFail($id);

        if ($route->trips()->exists()) {
            return back()->with('error', 'Không thể xóa tuyến đang có chuyến xe!');
        }

        $route->delete();

        return back()->with('success', 'Xóa tuyến đường thành công!');
    }
}
