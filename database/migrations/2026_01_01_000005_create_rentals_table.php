<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code')->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('drivers')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->timestampTz('returned_at')->nullable();
            $table->string('status')->default('pending_payment');
            $table->decimal('daily_rate_snapshot', 12, 2);
            $table->decimal('driver_fee_snapshot', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->integer('odometer_start')->nullable();
            $table->integer('odometer_end')->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'start_date', 'end_date']);
            $table->index('status');
        });

        DB::statement('ALTER TABLE rentals ADD CONSTRAINT rentals_dates_check CHECK (end_date >= start_date)');
        DB::statement("ALTER TABLE rentals ADD CONSTRAINT rentals_status_check CHECK (status IN ('pending_payment', 'awaiting_verification', 'confirmed', 'active', 'completed', 'cancelled'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
