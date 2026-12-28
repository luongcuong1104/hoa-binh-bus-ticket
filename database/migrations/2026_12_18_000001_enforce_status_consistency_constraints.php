<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Chuẩn hóa dữ liệu lệch trạng thái hiện có và bổ sung ràng buộc nhất quán
     * giữa bookings, tickets và trip_seats ở tầng CSDL.
     */
    public function up(): void
    {
        $driver = DB::connection()->getDriverName();

        // 1. Dọn dữ liệu lệch (nếu có): đơn đã hủy/hết hạn nhưng còn vé chưa hủy
        $inactiveBookingIds = DB::table('bookings')
            ->whereIn('payment_status', ['cancelled', 'expired'])
            ->pluck('id');

        if ($inactiveBookingIds->isNotEmpty()) {
            DB::table('tickets')
                ->whereIn('booking_id', $inactiveBookingIds)
                ->where('status', '!=', 'cancelled')
                ->update(['status' => 'cancelled']);
        }

        // 2. Dọn các vé pending nhưng ghế đã được giải phóng về available
        $orphanedPendingTicketIds = DB::table('tickets')
            ->join('trip_seats', 'tickets.trip_seat_id', '=', 'trip_seats.id')
            ->where('tickets.status', 'pending')
            ->where('trip_seats.status', 'available')
            ->pluck('tickets.id');

        if ($orphanedPendingTicketIds->isNotEmpty()) {
            DB::table('tickets')
                ->whereIn('id', $orphanedPendingTicketIds)
                ->update(['status' => 'cancelled']);
        }

        // 3. Partial Unique Index: mỗi trip_seat_id chỉ có tối đa 1 vé đang hiệu lực (status != 'cancelled')
        if (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS tickets_active_trip_seat_unique ON tickets (trip_seat_id) WHERE status != 'cancelled'");
        }

        // 4. Ràng buộc CHECK giá trị trạng thái hợp lệ cho PostgreSQL
        if ($driver === 'pgsql') {
            DB::statement("ALTER TABLE bookings ADD CONSTRAINT chk_bookings_payment_status CHECK (payment_status IN ('pending', 'paid', 'cancelled', 'expired'))");
            DB::statement("ALTER TABLE tickets ADD CONSTRAINT chk_tickets_status CHECK (status IN ('pending', 'paid', 'used', 'completed', 'cancelled'))");
            DB::statement("ALTER TABLE trip_seats ADD CONSTRAINT chk_trip_seats_status CHECK (status IN ('available', 'locked', 'booked'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::connection()->getDriverName();

        if (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement('DROP INDEX IF EXISTS tickets_active_trip_seat_unique');
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE bookings DROP CONSTRAINT IF EXISTS chk_bookings_payment_status');
            DB::statement('ALTER TABLE tickets DROP CONSTRAINT IF EXISTS chk_tickets_status');
            DB::statement('ALTER TABLE trip_seats DROP CONSTRAINT IF EXISTS chk_trip_seats_status');
        }
    }
};
