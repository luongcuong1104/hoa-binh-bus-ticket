<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 2. Bảng routes (Tuyến đường)
        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->string('origin', 100);
            $table->string('destination', 100);
            $table->integer('distance_km');
            $table->integer('duration_minutes');
            $table->decimal('base_price', 12, 2);
            $table->smallInteger('status')->default(1);
        });

        // 3. Bảng vehicles (Phương tiện xe khách)
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('license_plate', 20)->unique();
            $table->string('vehicle_type', 50);
            $table->integer('total_seats');
            $table->smallInteger('floors')->default(1);
            $table->smallInteger('status')->default(1);
        });

        // 4. Bảng seat_templates (Sơ đồ ghế mẫu theo xe)
        Schema::create('seat_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->string('seat_code', 10);
            $table->smallInteger('floor')->default(1);
            $table->smallInteger('row_num');
            $table->smallInteger('col_num');
            $table->unique(['vehicle_id', 'seat_code']);
        });

        // 5. Bảng trips (Lịch trình chuyến xe)
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('routes');
            $table->foreignId('vehicle_id')->constrained('vehicles');
            $table->dateTime('departure_time');
            $table->dateTime('arrival_time');
            $table->decimal('ticket_price', 12, 2);
            $table->string('status', 20)->default('open');
        });

        // 6. Bảng trip_seats (Trạng thái ghế theo từng chuyến xe)
        Schema::create('trip_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained('trips')->cascadeOnDelete();
            $table->string('seat_code', 10);
            $table->smallInteger('floor')->default(1);
            $table->string('status', 20)->default('available');
            $table->dateTime('locked_until')->nullable();
            $table->unique(['trip_id', 'seat_code']);
        });

        // 7. Bảng bookings (Đơn đặt vé)
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 30)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('trip_id')->constrained('trips');
            $table->string('passenger_name', 100);
            $table->string('passenger_phone', 15);
            $table->decimal('total_amount', 12, 2);
            $table->string('payment_method', 20);
            $table->string('payment_status', 20)->default('pending');
            $table->string('booked_by', 20)->default('customer');
            $table->dateTime('expired_at')->nullable();
        });

        // 8. Bảng tickets (Chi tiết vé điện tử theo từng ghế)
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 30)->unique();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('trip_seat_id')->constrained('trip_seats');
            $table->decimal('price', 12, 2);
            $table->string('status', 20)->default('pending');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('trip_seats');
        Schema::dropIfExists('trips');
        Schema::dropIfExists('seat_templates');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('routes');
    }
};
