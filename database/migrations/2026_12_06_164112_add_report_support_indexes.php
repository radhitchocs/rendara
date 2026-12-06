<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index foreign key yang belum ada (PostgreSQL tidak membuatnya otomatis). Dipakai join laporan
 * (payments/penalties → rentals, rentals → customers/drivers, maintenances → vehicles) dan
 * mempercepat cek ON DELETE RESTRICT saat data induk dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->index(['rental_id', 'status']));
        Schema::table('penalties', fn (Blueprint $table) => $table->index('rental_id'));
        Schema::table('maintenances', fn (Blueprint $table) => $table->index(['vehicle_id', 'started_at']));
        Schema::table('rentals', function (Blueprint $table) {
            $table->index('customer_id');
            $table->index('driver_id');
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropIndex(['rental_id', 'status']));
        Schema::table('penalties', fn (Blueprint $table) => $table->dropIndex(['rental_id']));
        Schema::table('maintenances', fn (Blueprint $table) => $table->dropIndex(['vehicle_id', 'started_at']));
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropIndex(['customer_id']);
            $table->dropIndex(['driver_id']);
        });
    }
};
