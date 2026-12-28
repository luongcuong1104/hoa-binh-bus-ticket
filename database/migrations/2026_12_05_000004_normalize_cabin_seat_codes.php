<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Chuẩn hóa mã phòng xe giường nằm cabin: 1..11 -> A1..A11 (tầng 1) và 12..22 -> B1..B11 (tầng 2).
     */
    public function up(): void
    {
        $cabinVehicleIds = DB::table('vehicles')
            ->whereRaw('LOWER(vehicle_type) LIKE ?', ['%cabin%'])
            ->pluck('id');

        if ($cabinVehicleIds->isEmpty()) {
            return;
        }

        $templates = DB::table('seat_templates')
            ->whereIn('vehicle_id', $cabinVehicleIds)
            ->get(['id', 'vehicle_id', 'seat_code', 'floor']);

        foreach ($templates as $tpl) {
            if (!ctype_digit((string) $tpl->seat_code)) {
                continue;
            }
            $num = (int) $tpl->seat_code;
            $newCode = ((int) $tpl->floor === 2 || $num > 11)
                ? 'B' . ($num > 11 ? $num - 11 : $num)
                : 'A' . $num;

            $exists = DB::table('seat_templates')
                ->where('vehicle_id', $tpl->vehicle_id)
                ->where('seat_code', $newCode)
                ->exists();

            if (!$exists) {
                DB::table('seat_templates')
                    ->where('id', $tpl->id)
                    ->update(['seat_code' => $newCode]);
            }
        }

        $cabinTripIds = DB::table('trips')
            ->whereIn('vehicle_id', $cabinVehicleIds)
            ->pluck('id');

        if ($cabinTripIds->isNotEmpty()) {
            $tripSeats = DB::table('trip_seats')
                ->whereIn('trip_id', $cabinTripIds)
                ->get(['id', 'trip_id', 'seat_code', 'floor']);

            foreach ($tripSeats as $ts) {
                if (!ctype_digit((string) $ts->seat_code)) {
                    continue;
                }
                $num = (int) $ts->seat_code;
                $newCode = ((int) $ts->floor === 2 || $num > 11)
                    ? 'B' . ($num > 11 ? $num - 11 : $num)
                    : 'A' . $num;

                $exists = DB::table('trip_seats')
                    ->where('trip_id', $ts->trip_id)
                    ->where('seat_code', $newCode)
                    ->exists();

                if (!$exists) {
                    DB::table('trip_seats')
                        ->where('id', $ts->id)
                        ->update(['seat_code' => $newCode]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Giữ nguyên dữ liệu đã chuẩn hóa theo tầng A/B.
    }
};
