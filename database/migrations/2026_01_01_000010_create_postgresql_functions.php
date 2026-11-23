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

        // 3. fn_distance_km (Haversine formula in pure PostgreSQL)
        DB::statement('
            CREATE OR REPLACE FUNCTION fn_distance_km(
                p_lat1 numeric,
                p_lng1 numeric,
                p_lat2 numeric,
                p_lng2 numeric
            )
            RETURNS numeric AS $$
            DECLARE
                r numeric := 6371.0; -- Radius bumi dalam km
                dlat numeric;
                dlng numeric;
                a numeric;
                c numeric;
            BEGIN
                IF p_lat1 IS NULL OR p_lng1 IS NULL OR p_lat2 IS NULL OR p_lng2 IS NULL THEN
                    RETURN NULL;
                END IF;

                dlat := radians(p_lat2 - p_lat1);
                dlng := radians(p_lng2 - p_lng1);

                a := sin(dlat / 2.0) ^ 2 +
                     cos(radians(p_lat1)) * cos(radians(p_lat2)) * (sin(dlng / 2.0) ^ 2);

                c := 2.0 * atan2(sqrt(a), sqrt(1.0 - a));

                RETURN ROUND((r * c)::numeric, 2);
            END;
            $$ LANGUAGE plpgsql IMMUTABLE STRICT;
        ');

        // 4. fn_partners_nearby
        DB::statement('
            CREATE OR REPLACE FUNCTION fn_partners_nearby(
                p_lat numeric,
                p_lng numeric,
                p_radius_km numeric DEFAULT 25.0
            )
            RETURNS TABLE (
                partner_id bigint,
                distance_km numeric
            ) AS $$
            BEGIN
                RETURN QUERY
                SELECT
                    p.id AS partner_id,
                    fn_distance_km(p_lat, p_lng, p.latitude, p.longitude) AS distance_km
                FROM partners p
                WHERE p.is_active = true
                  AND fn_distance_km(p_lat, p_lng, p.latitude, p.longitude) <= p_radius_km
                ORDER BY distance_km ASC;
            END;
            $$ LANGUAGE plpgsql STABLE;
        ');

        // 5. fn_available_vehicles (extended with type & partner_id)
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_available_vehicles(
                p_start date,
                p_end date,
                p_type text DEFAULT NULL,
                p_partner_id bigint DEFAULT NULL
            )
            RETURNS SETOF vehicles AS \$\$
            BEGIN
                RETURN QUERY
                SELECT v.*
                FROM vehicles v
                JOIN vehicle_categories vc ON vc.id = v.category_id
                WHERE v.status != 'maintenance'
                  AND (p_type IS NULL OR vc.type = p_type)
                  AND (p_partner_id IS NULL OR v.partner_id = p_partner_id)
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

        // 6. fn_partners_with_availability
        DB::statement('
            CREATE OR REPLACE FUNCTION fn_partners_with_availability(
                p_start date,
                p_end date,
                p_type text DEFAULT NULL
            )
            RETURNS TABLE (partner_id bigint) AS $$
            BEGIN
                RETURN QUERY
                SELECT DISTINCT v.partner_id
                FROM fn_available_vehicles(p_start, p_end, p_type, NULL) v;
            END;
            $$ LANGUAGE plpgsql STABLE;
        ');
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS fn_partners_with_availability(date, date, text)');
        DB::statement('DROP FUNCTION IF EXISTS fn_available_vehicles(date, date, text, bigint)');
        DB::statement('DROP FUNCTION IF EXISTS fn_partners_nearby(numeric, numeric, numeric)');
        DB::statement('DROP FUNCTION IF EXISTS fn_distance_km(numeric, numeric, numeric, numeric)');
        DB::statement('DROP FUNCTION IF EXISTS fn_calculate_total(bigint, bigint, date, date)');
        DB::statement('DROP FUNCTION IF EXISTS fn_rental_days(date, date)');
    }
};
