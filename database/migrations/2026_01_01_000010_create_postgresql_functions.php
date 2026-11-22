<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. fn_rental_days
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_rental_days(p_start date, p_end date)
            RETURNS integer AS \$\$
            BEGIN
                IF p_end < p_start THEN
                    RAISE EXCEPTION 'end_date cannot be earlier than start_date';
                END IF;
                RETURN (p_end - p_start) + 1;
            END;
            \$\$ LANGUAGE plpgsql IMMUTABLE;
        ");

        // 2. fn_calculate_total
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_calculate_total(
                p_vehicle_id bigint,
                p_driver_id bigint,
                p_start date,
                p_end date
            )
            RETURNS numeric(12,2) AS \$\$
            DECLARE
                v_days integer;
                v_vehicle_rate numeric(12,2);
                v_driver_fee numeric(12,2) := 0;
            BEGIN
                v_days := fn_rental_days(p_start, p_end);

                SELECT daily_rate INTO v_vehicle_rate
                FROM vehicles
                WHERE id = p_vehicle_id;

                IF v_vehicle_rate IS NULL THEN
                    RAISE EXCEPTION 'Vehicle with id % not found', p_vehicle_id;
                END IF;

                IF p_driver_id IS NOT NULL THEN
                    SELECT COALESCE(daily_fee, 0) INTO v_driver_fee
                    FROM drivers
                    WHERE id = p_driver_id;

                    IF v_driver_fee IS NULL THEN
                        v_driver_fee := 0;
                    END IF;
                END IF;

                RETURN (v_vehicle_rate + v_driver_fee) * v_days;
            END;
            \$\$ LANGUAGE plpgsql STABLE;
        ");

        // 3. fn_available_vehicles
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_available_vehicles(p_start date, p_end date)
            RETURNS SETOF vehicles AS \$\$
            BEGIN
                RETURN QUERY
                SELECT v.*
                FROM vehicles v
                WHERE v.status != 'maintenance'
                  AND NOT EXISTS (
                      SELECT 1
                      FROM maintenances m
                      WHERE m.vehicle_id = v.id
                        AND m.finished_at IS NULL
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM rentals r
                      WHERE r.vehicle_id = v.id
                        AND r.status IN ('pending_payment', 'awaiting_verification', 'confirmed', 'active')
                        AND daterange(r.start_date, r.end_date, '[]') && daterange(p_start, p_end, '[]')
                  );
            END;
            \$\$ LANGUAGE plpgsql STABLE;
        ");
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS fn_available_vehicles(date, date)');
        DB::statement('DROP FUNCTION IF EXISTS fn_calculate_total(bigint, bigint, date, date)');
        DB::statement('DROP FUNCTION IF EXISTS fn_rental_days(date, date)');
    }
};
