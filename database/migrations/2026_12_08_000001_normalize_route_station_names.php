<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chuẩn hóa tên điểm đi / điểm đến trong bảng routes sang tên Bến xe,
     * đồng thời gộp các tuyến bị trùng (cùng bến đi và bến đến).
     */
    public function up(): void
    {
        if (!Schema::hasTable('routes')) {
            return;
        }

        $stationMap = [
            'Hòa Bình' => 'Bến xe Hòa Bình',
            'Hà Nội (Mỹ Đình)' => 'Bến xe Mỹ Đình (Hà Nội)',
            'Hà Nội (Yên Nghĩa)' => 'Bến xe Yên Nghĩa (Hà Nội)',
            'Hà Nội (Giáp Bát)' => 'Bến xe Giáp Bát (Hà Nội)',
            'Hải Phòng (Vĩnh Niệm)' => 'Bến xe Vĩnh Niệm (Hải Phòng)',
            'Nam Định' => 'Bến xe Nam Định',
            'Ninh Bình' => 'Bến xe Ninh Bình',
            'Sơn La' => 'Bến xe Sơn La',
        ];

        $routes = DB::table('routes')->orderBy('id')->get();
        $canonicalIds = [];

        foreach ($routes as $route) {
            $newOrigin = $stationMap[trim($route->origin)] ?? trim($route->origin);
            $newDest = $stationMap[trim($route->destination)] ?? trim($route->destination);
            $key = mb_strtolower($newOrigin . '=>' . $newDest);

            if (isset($canonicalIds[$key])) {
                $targetId = $canonicalIds[$key];
                if (Schema::hasTable('trips')) {
                    DB::table('trips')
                        ->where('route_id', $route->id)
                        ->update(['route_id' => $targetId]);
                }
                DB::table('routes')->where('id', $route->id)->delete();
            } else {
                $canonicalIds[$key] = $route->id;
                DB::table('routes')
                    ->where('id', $route->id)
                    ->update([
                        'origin' => $newOrigin,
                        'destination' => $newDest,
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Giữ nguyên dữ liệu tên bến sau khi đã chuẩn hóa & gộp tuyến trùng.
    }
};
