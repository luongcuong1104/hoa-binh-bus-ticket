<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Chuẩn hóa mã ghế xe ghế ngồi từ "Ghế X" sang "X" (1, 2, 3...) để đồng nhất toàn hệ thống.
     */
    public function up(): void
    {
        $templates = DB::table('seat_templates')
            ->where('seat_code', 'like', 'Ghế %')
            ->get(['id', 'vehicle_id', 'seat_code']);

        foreach ($templates as $tpl) {
            $shortCode = trim(str_replace('Ghế ', '', $tpl->seat_code));
            if ($shortCode === '') {
                continue;
            }

            $exists = DB::table('seat_templates')
                ->where('vehicle_id', $tpl->vehicle_id)
                ->where('seat_code', $shortCode)
                ->exists();

            if (!$exists) {
                DB::table('seat_templates')
                    ->where('id', $tpl->id)
                    ->update(['seat_code' => $shortCode]);
            }
        }

        $tripSeats = DB::table('trip_seats')
            ->where('seat_code', 'like', 'Ghế %')
            ->get(['id', 'trip_id', 'seat_code']);

        foreach ($tripSeats as $ts) {
            $shortCode = trim(str_replace('Ghế ', '', $ts->seat_code));
            if ($shortCode === '') {
                continue;
            }

            $exists = DB::table('trip_seats')
                ->where('trip_id', $ts->trip_id)
                ->where('seat_code', $shortCode)
                ->exists();

            if (!$exists) {
                DB::table('trip_seats')
                    ->where('id', $ts->id)
                    ->update(['seat_code' => $shortCode]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không hoàn tác để tránh xung đột nếu đã phát sinh dữ liệu mới theo chuẩn 1, 2, 3...
    }
};
