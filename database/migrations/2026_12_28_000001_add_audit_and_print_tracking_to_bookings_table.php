<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'created_at')) {
                $table->timestamp('created_at')->nullable()->useCurrent();
            }
            if (!Schema::hasColumn('bookings', 'printed_by')) {
                $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('bookings', 'printed_at')) {
                $table->timestamp('printed_at')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'print_count')) {
                $table->unsignedInteger('print_count')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'printed_by')) {
                $table->dropConstrainedForeignId('printed_by');
            }
            $dropCols = array_values(array_filter(
                ['created_at', 'printed_at', 'print_count'],
                fn (string $col) => Schema::hasColumn('bookings', $col)
            ));
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
