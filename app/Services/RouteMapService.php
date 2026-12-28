<?php

namespace App\Services;

use App\Models\Route;
use App\Models\Trip;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RouteMapService
{
    /**
     * Khớp tọa độ bến xe theo tên đầy đủ hoặc từ khóa địa danh (không cần sửa code khi thêm tuyến mới).
     */
    public function resolveStationCoord(?string $stationName): array
    {
        $name = trim((string) $stationName);
        $stations = config('bus_stations.stations', []);

        if ($name !== '' && isset($stations[$name])) {
            return [
                'lat' => (float) $stations[$name]['lat'],
                'lng' => (float) $stations[$name]['lng'],
            ];
        }

        $normalized = $this->normalizeText($name);
        if ($normalized !== '') {
            foreach ($stations as $key => $coord) {
                $normKey = $this->normalizeText($key);
                if (str_contains($normalized, $normKey) || str_contains($normKey, $normalized)) {
                    return ['lat' => (float) $coord['lat'], 'lng' => (float) $coord['lng']];
                }
            }

            foreach (config('bus_stations.aliases', []) as $alias => $coord) {
                if (str_contains($normalized, $alias)) {
                    return ['lat' => (float) $coord['lat'], 'lng' => (float) $coord['lng']];
                }
            }
        }

        // Mặc định về Bến xe Hòa Bình nếu tên chưa có trong danh mục
        return ['lat' => 20.8172, 'lng' => 105.3376];
    }

    /**
     * Lấy đường đi thực tế bám mặt đường từ OSRM (cache 30 ngày), fallback về đường nối thẳng A -> B.
     * Trả về mảng [[lng, lat], ...] chuẩn GeoJSON / MapLibre GL.
     */
    public function getRoadGeometry(float $origLat, float $origLng, float $destLat, float $destLng): array
    {
        $fallback = [
            [$origLng, $origLat],
            [$destLng, $destLat],
        ];

        if (app()->runningUnitTests()) {
            return $fallback;
        }

        $cacheKey = sprintf('osrm_road_v1_%.4f_%.4f_%.4f_%.4f', $origLat, $origLng, $destLat, $destLng);

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && count($cached) >= 2) {
            return $cached;
        }

        try {
            $url = sprintf(
                'https://router.project-osrm.org/route/v1/driving/%s,%s;%s,%s?overview=full&geometries=geojson',
                $origLng,
                $origLat,
                $destLng,
                $destLat
            );

            $response = Http::timeout(10)
                ->withHeaders(['User-Agent' => 'HoaBinhBusTicket/1.0'])
                ->acceptJson()
                ->get($url);
            if ($response->successful()) {
                $coords = $response->json('routes.0.geometry.coordinates');
                if (is_array($coords) && count($coords) >= 2) {
                    Cache::put($cacheKey, $coords, now()->addDays(30));
                    return $coords;
                }
            }
        } catch (\Throwable $e) {
            // Bỏ qua lỗi mạng ngoài và dùng fallback nối thẳng A-B
        }

        return $fallback;
    }

    /**
     * Đọc tọa độ đã lưu trong DB (hoặc file route_geometries.json), không gọi mạng ngoài.
     */
    public function resolveStoredGeometry(?Route $route): ?array
    {
        if (!$route) {
            return null;
        }

        if (is_array($route->path_coordinates) && count($route->path_coordinates) >= 2) {
            return $route->path_coordinates;
        }

        $jsonPath = database_path('data/route_geometries.json');
        if (file_exists($jsonPath)) {
            static $staticMap = null;
            if ($staticMap === null) {
                $decoded = json_decode((string) file_get_contents($jsonPath), true);
                $staticMap = is_array($decoded) ? $decoded : [];
            }

            $key = "{$route->origin}|{$route->destination}";
            if (isset($staticMap[$key]) && is_array($staticMap[$key]) && count($staticMap[$key]) >= 2) {
                return $staticMap[$key];
            }
        }

        return null;
    }

    /**
     * Đồng bộ tọa độ đường đi vào cột routes.path_coordinates (chỉ gọi OSRM 1 lần khi tạo/sửa tuyến).
     */
    public function syncRoutePathCoordinates(Route $route, bool $force = false): Route
    {
        if (!$force && is_array($route->path_coordinates) && count($route->path_coordinates) >= 2) {
            return $route;
        }

        $jsonPath = database_path('data/route_geometries.json');
        if (file_exists($jsonPath)) {
            $geometries = json_decode((string) file_get_contents($jsonPath), true);
            $key = "{$route->origin}|{$route->destination}";
            if (is_array($geometries) && isset($geometries[$key]) && count($geometries[$key]) >= 2) {
                $route->update(['path_coordinates' => $geometries[$key]]);
                return $route->fresh();
            }
        }

        $orig = $this->resolveStationCoord($route->origin);
        $dest = $this->resolveStationCoord($route->destination);
        $coords = $this->getRoadGeometry($orig['lat'], $orig['lng'], $dest['lat'], $dest['lng']);

        if (count($coords) > 400) {
            $step = (int) ceil(count($coords) / 400);
            $sampled = [];
            $lastIdx = count($coords) - 1;
            foreach ($coords as $idx => $pt) {
                if ($idx === 0 || $idx === $lastIdx || $idx % $step === 0) {
                    $sampled[] = [round((float) $pt[0], 5), round((float) $pt[1], 5)];
                }
            }
            $coords = $sampled;
        }

        $route->update(['path_coordinates' => $coords]);

        return $route->fresh();
    }

    /**
     * Dữ liệu bản đồ cho 1 tuyến đường (dùng ở trang Quản lý tuyến xe của Admin).
     */
    public function buildRoutePayload(Route $route): array
    {
        $origCoord = $this->resolveStationCoord($route->origin);
        $destCoord = $this->resolveStationCoord($route->destination);

        return [
            'mode' => 'route',
            'route_id' => $route->id,
            'origin' => $route->origin,
            'destination' => $route->destination,
            'origin_lat' => $origCoord['lat'],
            'origin_lng' => $origCoord['lng'],
            'dest_lat' => $destCoord['lat'],
            'dest_lng' => $destCoord['lng'],
            'path_coordinates' => $this->resolveStoredGeometry($route),
            'distance_km' => (int) ($route->distance_km ?? 0),
            'duration_minutes' => (int) ($route->duration_minutes ?? 0),
            'base_price' => (float) ($route->base_price ?? 0),
            'trip_status' => 'route',
            'progress' => 0,
            'speed_kmh' => 0,
        ];
    }

    /**
     * Dữ liệu bản đồ cho 1 chuyến xe cụ thể (dùng trong Thông báo & Vé của tôi).
     */
    public function buildTripPayload(Trip $trip, ?string $bookingCode = null): array
    {
        $orig = $trip->route?->origin ?? 'Bến xe Hòa Bình';
        $dest = $trip->route?->destination ?? 'Bến xe Mỹ Đình (Hà Nội)';
        $origCoord = $this->resolveStationCoord($orig);
        $destCoord = $this->resolveStationCoord($dest);

        $dep = Carbon::parse($trip->departure_time);
        $durationMinutes = (int) ($trip->route?->duration_minutes ?? 90);
        $arr = $trip->arrival_time
            ? Carbon::parse($trip->arrival_time)
            : $dep->copy()->addMinutes(max(1, $durationMinutes));
        $now = Carbon::now();

        if ($trip->status === 'completed' || $now->gte($arr)) {
            $progress = 100;
        } elseif ($trip->status === 'departed' || $now->gte($dep)) {
            $totalSec = max(1, $dep->diffInSeconds($arr));
            $elapsedSec = max(0, $dep->diffInSeconds($now));
            $progress = (int) min(95, max(8, round(($elapsedSec / $totalSec) * 100)));
        } else {
            $progress = 0;
        }

        $distanceKm = (int) ($trip->route?->distance_km ?? 75);
        $avgSpeed = $durationMinutes > 0
            ? (int) max(40, min(85, round($distanceKm / ($durationMinutes / 60))))
            : 60;

        return [
            'mode' => 'trip',
            'trip_id' => $trip->id,
            'booking_code' => $bookingCode,
            'origin' => $orig,
            'destination' => $dest,
            'origin_lat' => $origCoord['lat'],
            'origin_lng' => $origCoord['lng'],
            'dest_lat' => $destCoord['lat'],
            'dest_lng' => $destCoord['lng'],
            'path_coordinates' => $this->resolveStoredGeometry($trip->route),
            'distance_km' => $distanceKm,
            'duration_minutes' => $durationMinutes,
            'trip_status' => $trip->status,
            'progress' => $progress,
            'speed_kmh' => ($trip->status === 'departed' || ($progress > 0 && $progress < 100)) ? $avgSpeed : 0,
            'departure_formatted' => $dep->format('H:i d/m/Y'),
            'arrival_formatted' => $arr->format('H:i d/m/Y'),
            'license_plate' => $trip->vehicle?->license_plate,
            'assistant_phone' => $trip->vehicle?->assistant_phone,
        ];
    }

    private function normalizeText(string $text): string
    {
        return Str::of($text)
            ->ascii()
            ->lower()
            ->replace(['(', ')', '-', '_', '.'], ' ')
            ->squish()
            ->toString();
    }
}
