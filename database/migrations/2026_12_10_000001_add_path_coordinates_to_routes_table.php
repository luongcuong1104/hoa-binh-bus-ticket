<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('routes', 'path_coordinates')) {
            Schema::table('routes', function (Blueprint $table) {
                $table->json('path_coordinates')->nullable()->after('status');
            });
        }

        $jsonPath = database_path('data/route_geometries.json');
        if (file_exists($jsonPath)) {
            $geometries = json_decode((string) file_get_contents($jsonPath), true);
            if (is_array($geometries)) {
                $routes = DB::table('routes')->get(['id', 'origin', 'destination']);
                foreach ($routes as $route) {
                    $key = "{$route->origin}|{$route->destination}";
                    if (isset($geometries[$key]) && is_array($geometries[$key]) && count($geometries[$key]) >= 2) {
                        DB::table('routes')
                            ->where('id', $route->id)
                            ->update(['path_coordinates' => json_encode($geometries[$key])]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('routes', 'path_coordinates')) {
            Schema::table('routes', function (Blueprint $table) {
                $table->dropColumn('path_coordinates');
            });
        }
    }
};
