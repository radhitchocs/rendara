<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement("
            ALTER TABLE rentals ADD CONSTRAINT rentals_no_vehicle_overlap
            EXCLUDE USING gist (vehicle_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
            WHERE (status IN ('pending_payment','awaiting_verification','confirmed','active'))
        ");

        DB::statement("
            ALTER TABLE rentals ADD CONSTRAINT rentals_no_driver_overlap
            EXCLUDE USING gist (driver_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
            WHERE (driver_id IS NOT NULL AND status IN ('pending_payment','awaiting_verification','confirmed','active'))
        ");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE rentals DROP CONSTRAINT IF EXISTS rentals_no_vehicle_overlap');
        DB::statement('ALTER TABLE rentals DROP CONSTRAINT IF EXISTS rentals_no_driver_overlap');
    }
};
