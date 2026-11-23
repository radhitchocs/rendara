<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('vehicle_categories')->restrictOnDelete();
            $table->string('plate_number')->unique();
            $table->string('brand');
            $table->string('model');
            $table->smallInteger('year');
            $table->string('transmission', 20);
            $table->smallInteger('seats');
            $table->string('fuel_type');
            $table->decimal('daily_rate', 12, 2);
            $table->string('status', 20)->default('available');
            $table->string('photo_path')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'status']);
            $table->index(['status', 'category_id']);
        });

        DB::statement("ALTER TABLE vehicles ADD CONSTRAINT vehicles_transmission_check CHECK (transmission IN ('manual', 'automatic'))");
        DB::statement("ALTER TABLE vehicles ADD CONSTRAINT vehicles_status_check CHECK (status IN ('available', 'rented', 'maintenance'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
