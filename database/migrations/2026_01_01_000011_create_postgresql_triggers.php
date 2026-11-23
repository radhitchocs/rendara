<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. trg_rentals_sync_vehicle_status
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_trg_rentals_sync_vehicle_status()
            RETURNS TRIGGER AS \$\$
            BEGIN
                IF NEW.status = 'active' AND (OLD.status IS DISTINCT FROM 'active') THEN
                    UPDATE vehicles
                    SET status = 'rented', updated_at = NOW()
                    WHERE id = NEW.vehicle_id;
                ELSIF OLD.status = 'active' AND NEW.status IN ('completed', 'cancelled') THEN
                    UPDATE vehicles
                    SET status = 'available', updated_at = NOW()
                    WHERE id = NEW.vehicle_id
                      AND status != 'maintenance';
                END IF;
                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ");

        DB::statement('
            CREATE TRIGGER trg_rentals_sync_vehicle_status
            AFTER UPDATE OF status ON rentals
            FOR EACH ROW
            EXECUTE FUNCTION fn_trg_rentals_sync_vehicle_status();
        ');

        // 2. trg_rentals_late_penalty
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_trg_rentals_late_penalty()
            RETURNS TRIGGER AS \$\$
            DECLARE
                v_late_days integer;
                v_penalty_amount numeric(12,2);
            BEGIN
                IF NEW.status = 'completed' AND NEW.returned_at IS NOT NULL THEN
                    v_late_days := (NEW.returned_at::date - NEW.end_date);
                    IF v_late_days > 0 THEN
                        IF NOT EXISTS (
                            SELECT 1 FROM penalties
                            WHERE rental_id = NEW.id AND type = 'late'
                        ) THEN
                            v_penalty_amount := v_late_days * NEW.daily_rate_snapshot * 1.5;
                            INSERT INTO penalties (rental_id, type, amount, notes, created_at, updated_at)
                            VALUES (
                                NEW.id,
                                'late',
                                v_penalty_amount,
                                'Denda keterlambatan ' || v_late_days || ' hari',
                                NOW(),
                                NOW()
                            );
                        END IF;
                    END IF;
                END IF;
                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ");

        DB::statement("
            CREATE TRIGGER trg_rentals_late_penalty
            AFTER UPDATE ON rentals
            FOR EACH ROW
            WHEN (NEW.status = 'completed' AND NEW.returned_at IS NOT NULL)
            EXECUTE FUNCTION fn_trg_rentals_late_penalty();
        ");

        // 3. trg_maintenances_sync_vehicle_status
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_trg_maintenances_sync_vehicle_status()
            RETURNS TRIGGER AS \$\$
            BEGIN
                IF NEW.finished_at IS NULL THEN
                    UPDATE vehicles
                    SET status = 'maintenance', updated_at = NOW()
                    WHERE id = NEW.vehicle_id;
                ELSE
                    IF EXISTS (
                        SELECT 1 FROM rentals
                        WHERE vehicle_id = NEW.vehicle_id AND status = 'active'
                    ) THEN
                        UPDATE vehicles
                        SET status = 'rented', updated_at = NOW()
                        WHERE id = NEW.vehicle_id;
                    ELSE
                        UPDATE vehicles
                        SET status = 'available', updated_at = NOW()
                        WHERE id = NEW.vehicle_id;
                    END IF;
                END IF;
                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ");

        DB::statement('
            CREATE TRIGGER trg_maintenances_sync_vehicle_status
            AFTER INSERT OR UPDATE ON maintenances
            FOR EACH ROW
            EXECUTE FUNCTION fn_trg_maintenances_sync_vehicle_status();
        ');

        // 4. trg_rentals_validate_partner_and_type
        DB::statement("
            CREATE OR REPLACE FUNCTION fn_trg_rentals_validate_partner_and_type()
            RETURNS TRIGGER AS \$\$
            DECLARE
                v_vehicle_partner_id bigint;
                v_vehicle_type varchar;
                v_driver_partner_id bigint;
            BEGIN
                SELECT v.partner_id, vc.type INTO v_vehicle_partner_id, v_vehicle_type
                FROM vehicles v
                JOIN vehicle_categories vc ON vc.id = v.category_id
                WHERE v.id = NEW.vehicle_id;

                IF NEW.driver_id IS NOT NULL THEN
                    IF v_vehicle_type != 'car' THEN
                        RAISE EXCEPTION 'Layanan sopir hanya tersedia untuk kendaraan mobil.' USING ERRCODE = '23514';
                    END IF;

                    SELECT d.partner_id INTO v_driver_partner_id
                    FROM drivers d
                    WHERE d.id = NEW.driver_id;

                    IF v_driver_partner_id IS DISTINCT FROM v_vehicle_partner_id THEN
                        RAISE EXCEPTION 'Sopir harus berasal dari mitra yang sama dengan kendaraan.' USING ERRCODE = '23514';
                    END IF;
                END IF;

                RETURN NEW;
            END;
            \$\$ LANGUAGE plpgsql;
        ");

        DB::statement('
            CREATE TRIGGER trg_rentals_validate_partner_and_type
            BEFORE INSERT OR UPDATE OF vehicle_id, driver_id ON rentals
            FOR EACH ROW
            EXECUTE FUNCTION fn_trg_rentals_validate_partner_and_type();
        ');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS trg_rentals_validate_partner_and_type ON rentals');
        DB::statement('DROP FUNCTION IF EXISTS fn_trg_rentals_validate_partner_and_type()');

        DB::statement('DROP TRIGGER IF EXISTS trg_maintenances_sync_vehicle_status ON maintenances');
        DB::statement('DROP FUNCTION IF EXISTS fn_trg_maintenances_sync_vehicle_status()');

        DB::statement('DROP TRIGGER IF EXISTS trg_rentals_late_penalty ON rentals');
        DB::statement('DROP FUNCTION IF EXISTS fn_trg_rentals_late_penalty()');

        DB::statement('DROP TRIGGER IF EXISTS trg_rentals_sync_vehicle_status ON rentals');
        DB::statement('DROP FUNCTION IF EXISTS fn_trg_rentals_sync_vehicle_status()');
    }
};
