<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bổ sung các chỉ mục kết hợp (Composite Indexes) cho truy vấn lọc chuyến, ghế trống, đơn đặt và vé.
     */
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->index(['status', 'departure_time'], 'idx_trips_status_departure');
            $table->index(['route_id', 'status', 'departure_time'], 'idx_trips_route_status_departure');
        });

        Schema::table('trip_seats', function (Blueprint $table) {
            $table->index(['trip_id', 'status'], 'idx_trip_seats_trip_status');
            $table->index(['status', 'locked_until'], 'idx_trip_seats_status_locked');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->index(['user_id', 'payment_status'], 'idx_bookings_user_payment');
            $table->index(['payment_status', 'expired_at'], 'idx_bookings_payment_expired');
        });

        Schema::table('tickets', function (Blueprint $table) {
            $table->index(['status', 'trip_seat_id'], 'idx_tickets_status_seat');
        });
    }

    /**
     * Gỡ bỏ các chỉ mục hiệu năng.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('idx_tickets_status_seat');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex('idx_bookings_user_payment');
            $table->dropIndex('idx_bookings_payment_expired');
        });

        Schema::table('trip_seats', function (Blueprint $table) {
            $table->dropIndex('idx_trip_seats_trip_status');
            $table->dropIndex('idx_trip_seats_status_locked');
        });

        Schema::table('trips', function (Blueprint $table) {
            $table->dropIndex('idx_trips_status_departure');
            $table->dropIndex('idx_trips_route_status_departure');
        });
    }
};
