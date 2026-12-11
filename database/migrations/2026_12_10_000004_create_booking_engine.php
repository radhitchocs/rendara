<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Mesin peminjaman di PostgreSQL. Semua aturan bisnis penting ditegakkan di sini; aplikasi hanya
 * menerjemahkan errornya. Kode SQLSTATE khusus:
 *   23P01 bentrok jadwal (exclusion constraint occupancies_no_overlap)
 *   SPJ01 stok tidak cukup        SPJ02 akun diblokir sanksi     SPJ03 melebihi kapasitas
 *   SPJ04 transisi/aksi tidak sah SPJ05 unit item berbeda        SPJ06 item tidak bisa dipinjam
 *   SPJ07 waktu sudah lewat       SPJ08 pengajuan tanpa item     SPJ09 tidak berwenang
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // Konteks aplikasi (dipasang per transaksi oleh middleware) & aturan
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            -- Di luar role aplikasi (seeder, cron, migrasi, fungsi SECURITY DEFINER) = 'system'
            CREATE OR REPLACE FUNCTION fn_ctx_role() RETURNS text LANGUAGE sql STABLE AS $$
                SELECT CASE WHEN current_user = 'sipinjam_app'
                    THEN COALESCE(NULLIF(current_setting('app.role', true), ''), 'publik')
                    ELSE 'system' END
            $$;

            CREATE OR REPLACE FUNCTION fn_ctx_user_id() RETURNS bigint LANGUAGE sql STABLE AS $$
                SELECT NULLIF(current_setting('app.user_id', true), '')::bigint
            $$;

            CREATE OR REPLACE FUNCTION fn_ctx_unit_ids() RETURNS bigint[] LANGUAGE sql STABLE AS $$
                SELECT COALESCE(string_to_array(NULLIF(current_setting('app.unit_ids', true), ''), ',')::bigint[], '{}')
            $$;

            CREATE OR REPLACE FUNCTION fn_ctx_sees_all() RETURNS boolean LANGUAGE sql STABLE AS $$
                SELECT fn_ctx_role() IN ('system', 'superadmin', 'pimpinan')
            $$;

            CREATE OR REPLACE FUNCTION fn_ctx_can_manage(p_unit_id bigint) RETURNS boolean LANGUAGE sql STABLE AS $$
                SELECT fn_ctx_role() IN ('system', 'superadmin')
                    OR (fn_ctx_role() IN ('laboran', 'tu') AND p_unit_id = ANY (fn_ctx_unit_ids()))
            $$;

            CREATE OR REPLACE FUNCTION fn_rule(p_key text) RETURNS integer LANGUAGE sql STABLE AS $$
                SELECT value FROM rule_settings WHERE key = p_key
            $$;

            -- Tanggal + jam WIB → rentang waktu absolut [mulai, selesai)
            CREATE OR REPLACE FUNCTION fn_wib_range(p_date date, p_start time, p_end time) RETURNS tstzrange LANGUAGE sql STABLE AS $$
                SELECT tstzrange((p_date + p_start) AT TIME ZONE 'Asia/Jakarta', (p_date + p_end) AT TIME ZONE 'Asia/Jakarta', '[)')
            $$;

            CREATE OR REPLACE FUNCTION fn_booking_is_active(p_status text) RETURNS boolean LANGUAGE sql IMMUTABLE AS $$
                SELECT p_status IN ('diajukan', 'disetujui_1', 'disetujui', 'dipinjam', 'terlambat')
            $$;

            CREATE OR REPLACE FUNCTION fn_occupancy_state(p_status text) RETURNS text LANGUAGE sql IMMUTABLE AS $$
                SELECT CASE p_status
                    WHEN 'diajukan' THEN 'menunggu' WHEN 'disetujui_1' THEN 'menunggu'
                    WHEN 'disetujui' THEN 'disetujui'
                    WHEN 'dipinjam' THEN 'dipinjam' WHEN 'terlambat' THEN 'dipinjam'
                    WHEN 'selesai' THEN 'selesai' END
            $$;

            CREATE OR REPLACE FUNCTION fn_booking_transition_allowed(p_from text, p_to text) RETURNS boolean LANGUAGE sql IMMUTABLE AS $$
                SELECT p_from || '>' || p_to = ANY (ARRAY[
                    'draft>diajukan', 'draft>dibatalkan', 'draft>kedaluwarsa',
                    'diajukan>disetujui_1', 'diajukan>disetujui', 'diajukan>ditolak', 'diajukan>dibatalkan', 'diajukan>kedaluwarsa',
                    'disetujui_1>disetujui', 'disetujui_1>ditolak', 'disetujui_1>dibatalkan', 'disetujui_1>kedaluwarsa',
                    'disetujui>dipinjam', 'disetujui>dibatalkan', 'disetujui>kedaluwarsa',
                    'dipinjam>selesai', 'dipinjam>terlambat', 'terlambat>selesai'
                ])
            $$;

            CREATE OR REPLACE FUNCTION fn_new_booking_code() RETURNS text LANGUAGE sql VOLATILE AS $$
                SELECT 'PJM-' || upper(substr(md5(random()::text || clock_timestamp()::text), 1, 8))
            $$;
            ALTER TABLE bookings ALTER COLUMN code SET DEFAULT fn_new_booking_code();
        SQL);

        // ------------------------------------------------------------------
        // Jadwal kuliah mingguan → slot nyata (generate_series), lewati libur/UTS/UAS
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_expand_course_schedule(p_schedule_id bigint) RETURNS integer LANGUAGE plpgsql AS $$
            DECLARE
                v_count integer;
                v_conflict record;
            BEGIN
                DELETE FROM occupancies WHERE course_schedule_id = p_schedule_id;

                INSERT INTO occupancies (resource_key, room_id, source_type, course_schedule_id, state, label, period)
                SELECT 'room:' || cs.room_id, cs.room_id, 'kuliah', cs.id, 'kuliah',
                       cs.course_name || COALESCE(' (' || cs.class_name || ')', ''),
                       fn_wib_range(d::date, cs.starts_at, cs.ends_at)
                FROM course_schedules cs
                JOIN semesters s ON s.id = cs.semester_id
                CROSS JOIN LATERAL generate_series(s.starts_on, s.ends_on, interval '1 day') AS d
                WHERE cs.id = p_schedule_id
                  AND EXTRACT(ISODOW FROM d) = cs.day_of_week
                  AND NOT EXISTS (
                      SELECT 1 FROM academic_calendar_exceptions e
                      WHERE e.blocks_courses
                        AND d::date BETWEEN e.starts_on AND e.ends_on
                        AND (e.semester_id IS NULL OR e.semester_id = cs.semester_id)
                  );

                GET DIAGNOSTICS v_count = ROW_COUNT;
                RETURN v_count;
            EXCEPTION WHEN exclusion_violation THEN
                SELECT o.label, r.name AS room_name INTO v_conflict
                FROM course_schedules cs
                JOIN occupancies o ON o.room_id = cs.room_id AND o.course_schedule_id IS DISTINCT FROM cs.id
                JOIN rooms r ON r.id = cs.room_id
                WHERE cs.id = p_schedule_id
                  AND EXTRACT(ISODOW FROM lower(o.period) AT TIME ZONE 'Asia/Jakarta') = cs.day_of_week
                  AND (lower(o.period) AT TIME ZONE 'Asia/Jakarta')::time < cs.ends_at
                  AND (upper(o.period) AT TIME ZONE 'Asia/Jakarta')::time > cs.starts_at
                LIMIT 1;
                RAISE EXCEPTION 'Jadwal kuliah bentrok di % dengan "%".', v_conflict.room_name, v_conflict.label
                    USING ERRCODE = '23P01';
            END $$;

            CREATE OR REPLACE FUNCTION fn_expand_course_schedules(p_semester_id bigint DEFAULT NULL) RETURNS integer LANGUAGE plpgsql AS $$
            DECLARE
                v_total integer := 0;
                v_id bigint;
            BEGIN
                FOR v_id IN SELECT id FROM course_schedules WHERE p_semester_id IS NULL OR semester_id = p_semester_id ORDER BY id LOOP
                    v_total := v_total + fn_expand_course_schedule(v_id);
                END LOOP;
                RETURN v_total;
            END $$;

            CREATE OR REPLACE FUNCTION fn_trg_course_schedules_expand() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                PERFORM fn_expand_course_schedule(NEW.id);
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_course_schedules_expand
            AFTER INSERT OR UPDATE OF semester_id, room_id, day_of_week, starts_at, ends_at, course_name, class_name ON course_schedules
            FOR EACH ROW EXECUTE FUNCTION fn_trg_course_schedules_expand();

            CREATE OR REPLACE FUNCTION fn_trg_calendar_exceptions_reexpand() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                PERFORM fn_expand_course_schedules(CASE WHEN TG_OP = 'DELETE' THEN OLD.semester_id ELSE NEW.semester_id END);
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_calendar_exceptions_reexpand
            AFTER INSERT OR UPDATE OR DELETE ON academic_calendar_exceptions
            FOR EACH ROW EXECUTE FUNCTION fn_trg_calendar_exceptions_reexpand();
        SQL);

        // ------------------------------------------------------------------
        // Stok alat berjumlah: total pinjaman beririsan ≤ stok (advisory lock per stok)
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_check_stock(p_stock_id bigint, p_period tstzrange, p_qty integer, p_exclude_item bigint DEFAULT NULL)
            RETURNS integer LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            DECLARE
                v_total integer;
                v_name text;
                v_used integer;
            BEGIN
                -- Kunci per stok sampai akhir transaksi: pengajuan bersamaan diproses bergiliran
                PERFORM pg_advisory_xact_lock(hashtext('asset_stock:' || p_stock_id));

                SELECT quantity, name INTO v_total, v_name FROM asset_stocks WHERE id = p_stock_id;

                SELECT COALESCE(SUM(bi.quantity), 0) INTO v_used
                FROM booking_items bi
                JOIN bookings b ON b.id = bi.booking_id
                WHERE bi.asset_stock_id = p_stock_id
                  AND fn_booking_is_active(b.status)
                  AND b.period && p_period
                  AND (p_exclude_item IS NULL OR bi.id <> p_exclude_item);

                IF v_used + p_qty > v_total THEN
                    RAISE EXCEPTION 'Stok "%" tidak cukup: tersisa % dari %, diminta %.', v_name, GREATEST(v_total - v_used, 0), v_total, p_qty
                        USING ERRCODE = 'SPJ01';
                END IF;

                RETURN v_total - v_used - p_qty;
            END $$;

            -- Sisa stok pada rentang waktu (untuk cek ketersediaan di form; tidak membuka data pinjaman orang lain)
            CREATE OR REPLACE FUNCTION fn_stock_remaining(p_stock_id bigint, p_period tstzrange) RETURNS integer
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public AS $$
                SELECT s.quantity - COALESCE((
                    SELECT SUM(bi.quantity)::integer
                    FROM booking_items bi
                    JOIN bookings b ON b.id = bi.booking_id
                    WHERE bi.asset_stock_id = s.id AND fn_booking_is_active(b.status) AND b.period && p_period
                ), 0)
                FROM asset_stocks s WHERE s.id = p_stock_id
            $$;
        SQL);

        // ------------------------------------------------------------------
        // Item peminjaman → occupancies (ruang/aset) atau cek stok
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_occupy_booking_item(p_item_id bigint) RETURNS void
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            DECLARE
                i booking_items%ROWTYPE;
                b bookings%ROWTYPE;
                v_key text;
                v_conflict record;
            BEGIN
                SELECT * INTO i FROM booking_items WHERE id = p_item_id;
                SELECT * INTO b FROM bookings WHERE id = i.booking_id;

                IF i.item_type = 'stok' THEN
                    PERFORM fn_check_stock(i.asset_stock_id, b.period, i.quantity, i.id);
                    RETURN;
                END IF;

                v_key := CASE WHEN i.room_id IS NOT NULL THEN 'room:' || i.room_id ELSE 'asset:' || i.asset_id END;

                BEGIN
                    INSERT INTO occupancies (resource_key, room_id, asset_id, source_type, booking_item_id, booking_id, state, label, period)
                    VALUES (v_key, i.room_id, i.asset_id, 'peminjaman', i.id, b.id, fn_occupancy_state(b.status), b.purpose, b.period);
                EXCEPTION WHEN exclusion_violation THEN
                    SELECT o.label, o.source_type,
                           to_char(lower(o.period) AT TIME ZONE 'Asia/Jakarta', 'DD-MM-YYYY HH24:MI') AS starts,
                           to_char(upper(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS ends,
                           COALESCE(r.name, a.name) AS resource
                    INTO v_conflict
                    FROM occupancies o
                    LEFT JOIN rooms r ON r.id = o.room_id
                    LEFT JOIN assets a ON a.id = o.asset_id
                    WHERE o.resource_key = v_key AND o.period && b.period
                    ORDER BY lower(o.period)
                    LIMIT 1;
                    RAISE EXCEPTION '% sudah terpakai (%: "%") pada % – %.',
                        v_conflict.resource, v_conflict.source_type, v_conflict.label, v_conflict.starts, v_conflict.ends
                        USING ERRCODE = '23P01';
                END;
            END $$;

            CREATE OR REPLACE FUNCTION fn_trg_booking_items_before() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                v_booking bookings%ROWTYPE;
                v_unit bigint;
                v_bookable boolean;
                v_name text;
                v_status text;
            BEGIN
                SELECT * INTO v_booking FROM bookings WHERE id = NEW.booking_id;
                IF v_booking.status NOT IN ('draft', 'diajukan') THEN
                    RAISE EXCEPTION 'Item hanya dapat diubah selama pengajuan belum diproses.' USING ERRCODE = 'SPJ04';
                END IF;

                IF NEW.item_type = 'ruang' THEN
                    SELECT unit_id, is_bookable, name INTO v_unit, v_bookable, v_name FROM rooms WHERE id = NEW.room_id;
                ELSIF NEW.item_type = 'aset' THEN
                    SELECT unit_id, is_bookable AND status <> 'rusak', name, status INTO v_unit, v_bookable, v_name, v_status FROM assets WHERE id = NEW.asset_id;
                ELSE
                    SELECT unit_id, quantity > 0, name INTO v_unit, v_bookable, v_name FROM asset_stocks WHERE id = NEW.asset_stock_id;
                END IF;

                IF NOT v_bookable THEN
                    RAISE EXCEPTION '"%" tidak dapat dipinjam.', v_name USING ERRCODE = 'SPJ06';
                END IF;
                IF v_unit IS DISTINCT FROM v_booking.unit_id THEN
                    RAISE EXCEPTION '"%" dikelola unit lain. Satu pengajuan hanya untuk satu unit pengelola.', v_name USING ERRCODE = 'SPJ05';
                END IF;
                RETURN NEW;
            END $$;

            CREATE TRIGGER trg_booking_items_before
            BEFORE INSERT OR UPDATE ON booking_items
            FOR EACH ROW EXECUTE FUNCTION fn_trg_booking_items_before();

            CREATE OR REPLACE FUNCTION fn_trg_booking_items_after() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF fn_booking_is_active((SELECT status FROM bookings WHERE id = NEW.booking_id)) THEN
                    PERFORM fn_occupy_booking_item(NEW.id);
                END IF;
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_booking_items_after
            AFTER INSERT ON booking_items
            FOR EACH ROW EXECUTE FUNCTION fn_trg_booking_items_after();
        SQL);

        // ------------------------------------------------------------------
        // Mesin status peminjaman
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_trg_bookings_before() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                v_blocked timestamptz;
                v_items integer;
                v_levels integer;
                v_room record;
            BEGIN
                IF TG_OP = 'INSERT' THEN
                    IF NEW.status <> 'draft' THEN
                        RAISE EXCEPTION 'Peminjaman baru harus dibuat sebagai draft, lalu diajukan.' USING ERRCODE = 'SPJ04';
                    END IF;
                    RETURN NEW;
                END IF;

                IF NEW.period IS DISTINCT FROM OLD.period AND OLD.status <> 'draft' THEN
                    RAISE EXCEPTION 'Waktu peminjaman tidak dapat diubah setelah diajukan.' USING ERRCODE = 'SPJ04';
                END IF;

                IF NEW.status = OLD.status THEN
                    RETURN NEW;
                END IF;

                IF NOT fn_booking_transition_allowed(OLD.status, NEW.status) THEN
                    RAISE EXCEPTION 'Status peminjaman tidak dapat diubah dari "%" ke "%".', OLD.status, NEW.status USING ERRCODE = 'SPJ04';
                END IF;

                IF NEW.status = 'diajukan' THEN
                    SELECT blocked_until INTO v_blocked FROM users WHERE id = NEW.user_id;
                    IF v_blocked IS NOT NULL AND v_blocked > now() THEN
                        RAISE EXCEPTION 'Akun diblokir sampai % karena poin sanksi.', to_char(v_blocked AT TIME ZONE 'Asia/Jakarta', 'DD-MM-YYYY HH24:MI')
                            USING ERRCODE = 'SPJ02';
                    END IF;

                    IF lower(NEW.period) < now() AND COALESCE(current_setting('app.allow_past', true), '') <> 'on' THEN
                        RAISE EXCEPTION 'Waktu mulai peminjaman sudah lewat.' USING ERRCODE = 'SPJ07';
                    END IF;

                    SELECT count(*), max(COALESCE(r.approval_levels, a.approval_levels, s.approval_levels))
                    INTO v_items, v_levels
                    FROM booking_items bi
                    LEFT JOIN rooms r ON r.id = bi.room_id
                    LEFT JOIN assets a ON a.id = bi.asset_id
                    LEFT JOIN asset_stocks s ON s.id = bi.asset_stock_id
                    WHERE bi.booking_id = NEW.id;

                    IF v_items = 0 THEN
                        RAISE EXCEPTION 'Pengajuan harus berisi minimal satu ruang atau alat.' USING ERRCODE = 'SPJ08';
                    END IF;

                    SELECT r.name, r.capacity INTO v_room
                    FROM booking_items bi JOIN rooms r ON r.id = bi.room_id
                    WHERE bi.booking_id = NEW.id AND r.capacity < NEW.participants
                    ORDER BY r.capacity LIMIT 1;
                    IF FOUND THEN
                        RAISE EXCEPTION 'Jumlah peserta (%) melebihi kapasitas % (% orang).', NEW.participants, v_room.name, v_room.capacity
                            USING ERRCODE = 'SPJ03';
                    END IF;

                    NEW.required_levels := v_levels;
                    NEW.submitted_at := now();
                    NEW.expires_at := LEAST(lower(NEW.period), now() + make_interval(hours => fn_rule('approval_expire_hours')));
                ELSIF NEW.status = 'disetujui' THEN
                    NEW.approved_at := now();
                ELSIF NEW.status = 'dibatalkan' THEN
                    NEW.cancelled_at := now();
                END IF;

                RETURN NEW;
            END $$;

            CREATE TRIGGER trg_bookings_before
            BEFORE INSERT OR UPDATE ON bookings
            FOR EACH ROW EXECUTE FUNCTION fn_trg_bookings_before();

            -- Daftar tunggu: naikkan antrean pertama yang masih muat (SKIP LOCKED untuk proses bersamaan)
            CREATE OR REPLACE FUNCTION fn_promote_waitlist(p_freed_booking_id bigint) RETURNS bigint
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            DECLARE
                r record;
            BEGIN
                FOR r IN
                    SELECT w.id AS waitlist_id, w.booking_id
                    FROM waitlists w
                    JOIN bookings b ON b.id = w.booking_id
                    JOIN bookings f ON f.id = p_freed_booking_id
                    WHERE w.status = 'menunggu'
                      AND b.status = 'draft'
                      AND b.period && f.period
                      AND EXISTS (
                          SELECT 1 FROM booking_items wi
                          JOIN booking_items fi ON fi.booking_id = f.id
                          WHERE wi.booking_id = b.id
                            AND (wi.room_id = fi.room_id OR wi.asset_id = fi.asset_id OR wi.asset_stock_id = fi.asset_stock_id)
                      )
                    ORDER BY w.created_at, w.id
                    FOR UPDATE OF w SKIP LOCKED
                LOOP
                    BEGIN
                        UPDATE bookings SET status = 'diajukan', updated_at = now() WHERE id = r.booking_id;
                        RETURN r.booking_id;
                    EXCEPTION WHEN exclusion_violation OR SQLSTATE 'SPJ01' OR SQLSTATE 'SPJ02' OR SQLSTATE 'SPJ03' OR SQLSTATE 'SPJ07' THEN
                        -- Masih bentrok dengan pemakaian lain / stok kurang / pemohon diblokir: coba antrean berikutnya
                        CONTINUE;
                    END;
                END LOOP;
                RETURN NULL;
            END $$;

            CREATE OR REPLACE FUNCTION fn_trg_bookings_after() RETURNS trigger
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            DECLARE
                v_was boolean := fn_booking_is_active(OLD.status);
                v_is boolean := fn_booking_is_active(NEW.status);
                v_item bigint;
            BEGIN
                IF NOT v_was AND v_is THEN
                    FOR v_item IN SELECT id FROM booking_items WHERE booking_id = NEW.id ORDER BY id LOOP
                        PERFORM fn_occupy_booking_item(v_item);
                    END LOOP;

                    INSERT INTO approvals (booking_id, level, approver_role, created_at, updated_at)
                    VALUES (NEW.id, 1, 'pengelola', now(), now()) ON CONFLICT DO NOTHING;
                    IF NEW.required_levels = 2 THEN
                        INSERT INTO approvals (booking_id, level, approver_role, created_at, updated_at)
                        VALUES (NEW.id, 2, 'pimpinan', now(), now()) ON CONFLICT DO NOTHING;
                    END IF;

                    UPDATE waitlists SET status = 'dinaikkan', promoted_at = now(), updated_at = now()
                    WHERE booking_id = NEW.id AND status = 'menunggu';
                ELSIF v_was AND v_is THEN
                    UPDATE occupancies SET state = fn_occupancy_state(NEW.status) WHERE booking_id = NEW.id;
                ELSIF v_was AND NEW.status = 'selesai' THEN
                    UPDATE occupancies SET state = 'selesai' WHERE booking_id = NEW.id;
                ELSIF v_was THEN
                    -- ditolak / dibatalkan / kedaluwarsa: lepas slot, tutup persetujuan, naikkan antrean
                    DELETE FROM occupancies WHERE booking_id = NEW.id;
                    UPDATE approvals SET decision = 'dibatalkan', decided_at = now(), updated_at = now()
                    WHERE booking_id = NEW.id AND decision = 'menunggu';
                    PERFORM fn_promote_waitlist(NEW.id);
                ELSE
                    UPDATE waitlists SET status = CASE WHEN NEW.status = 'kedaluwarsa' THEN 'kedaluwarsa' ELSE 'batal' END, updated_at = now()
                    WHERE booking_id = NEW.id AND status = 'menunggu';
                END IF;

                IF NEW.status = 'dipinjam' THEN
                    UPDATE assets SET status = 'dipinjam', updated_at = now()
                    WHERE id IN (SELECT asset_id FROM booking_items WHERE booking_id = NEW.id AND asset_id IS NOT NULL);
                ELSIF NEW.status = 'selesai' THEN
                    UPDATE assets SET status = 'tersedia', updated_at = now()
                    WHERE status = 'dipinjam' AND id IN (SELECT asset_id FROM booking_items WHERE booking_id = NEW.id AND asset_id IS NOT NULL);
                END IF;

                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_bookings_after
            AFTER UPDATE OF status ON bookings
            FOR EACH ROW WHEN (OLD.status IS DISTINCT FROM NEW.status)
            EXECUTE FUNCTION fn_trg_bookings_after();
        SQL);

        // ------------------------------------------------------------------
        // Persetujuan bertingkat
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_trg_approvals_before() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                b bookings%ROWTYPE;
                v_role text := fn_ctx_role();
            BEGIN
                IF NEW.decision = OLD.decision THEN
                    RETURN NEW;
                END IF;
                IF OLD.decision <> 'menunggu' THEN
                    RAISE EXCEPTION 'Keputusan persetujuan ini sudah final.' USING ERRCODE = 'SPJ04';
                END IF;
                IF NEW.decision = 'dibatalkan' THEN
                    NEW.decided_at := now();
                    RETURN NEW;
                END IF;

                SELECT * INTO b FROM bookings WHERE id = NEW.booking_id;
                IF b.status IS NULL OR b.status NOT IN ('diajukan', 'disetujui_1') THEN
                    RAISE EXCEPTION 'Peminjaman ini tidak sedang menunggu persetujuan.' USING ERRCODE = 'SPJ04';
                END IF;
                IF NEW.level = 2 AND NOT EXISTS (SELECT 1 FROM approvals WHERE booking_id = NEW.booking_id AND level = 1 AND decision = 'disetujui') THEN
                    RAISE EXCEPTION 'Persetujuan tingkat 2 menunggu keputusan tingkat 1.' USING ERRCODE = 'SPJ04';
                END IF;
                IF v_role NOT IN ('system', 'superadmin') THEN
                    IF NEW.level = 1 AND NOT (v_role IN ('laboran', 'tu') AND b.unit_id = ANY (fn_ctx_unit_ids())) THEN
                        RAISE EXCEPTION 'Anda bukan pengelola unit untuk peminjaman ini.' USING ERRCODE = 'SPJ09';
                    END IF;
                    IF NEW.level = 2 AND v_role <> 'pimpinan' THEN
                        RAISE EXCEPTION 'Persetujuan tingkat 2 hanya dapat diberikan pimpinan.' USING ERRCODE = 'SPJ09';
                    END IF;
                END IF;
                IF NEW.decision = 'ditolak' AND COALESCE(btrim(NEW.note), '') = '' THEN
                    RAISE EXCEPTION 'Alasan penolakan wajib diisi.' USING ERRCODE = 'SPJ04';
                END IF;

                NEW.decided_at := now();
                NEW.approver_id := COALESCE(NEW.approver_id, fn_ctx_user_id());
                RETURN NEW;
            END $$;

            CREATE TRIGGER trg_approvals_before
            BEFORE UPDATE ON approvals
            FOR EACH ROW EXECUTE FUNCTION fn_trg_approvals_before();

            CREATE OR REPLACE FUNCTION fn_trg_approvals_after() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.decision = 'disetujui' THEN
                    UPDATE bookings
                    SET status = CASE WHEN NEW.level >= required_levels THEN 'disetujui' ELSE 'disetujui_1' END, updated_at = now()
                    WHERE id = NEW.booking_id;
                ELSIF NEW.decision = 'ditolak' THEN
                    UPDATE bookings SET status = 'ditolak', cancel_reason = NEW.note, updated_at = now() WHERE id = NEW.booking_id;
                END IF;
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_approvals_after
            AFTER UPDATE OF decision ON approvals
            FOR EACH ROW WHEN (OLD.decision IS DISTINCT FROM NEW.decision)
            EXECUTE FUNCTION fn_trg_approvals_after();
        SQL);

        // ------------------------------------------------------------------
        // Serah-terima, keterlambatan, sanksi & blokir
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_trg_handovers_before() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                b bookings%ROWTYPE;
            BEGIN
                SELECT * INTO b FROM bookings WHERE id = NEW.booking_id;

                IF TG_OP = 'INSERT' THEN
                    IF b.status <> 'disetujui' THEN
                        RAISE EXCEPTION 'Serah-terima hanya untuk peminjaman yang sudah disetujui.' USING ERRCODE = 'SPJ04';
                    END IF;
                    NEW.checked_out_by := COALESCE(NEW.checked_out_by, fn_ctx_user_id());
                    RETURN NEW;
                END IF;

                IF OLD.checked_in_at IS NOT NULL AND NEW.checked_in_at IS DISTINCT FROM OLD.checked_in_at THEN
                    RAISE EXCEPTION 'Pengembalian sudah dicatat.' USING ERRCODE = 'SPJ04';
                END IF;
                IF OLD.checked_in_at IS NULL AND NEW.checked_in_at IS NOT NULL THEN
                    NEW.late_minutes := GREATEST(0, floor(EXTRACT(EPOCH FROM NEW.checked_in_at - upper(b.period)) / 60))::integer;
                    NEW.checked_in_by := COALESCE(NEW.checked_in_by, fn_ctx_user_id());
                END IF;
                RETURN NEW;
            END $$;

            CREATE TRIGGER trg_handovers_before
            BEFORE INSERT OR UPDATE ON handovers
            FOR EACH ROW EXECUTE FUNCTION fn_trg_handovers_before();

            CREATE OR REPLACE FUNCTION fn_trg_handovers_after() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                b bookings%ROWTYPE;
            BEGIN
                SELECT * INTO b FROM bookings WHERE id = NEW.booking_id;

                IF TG_OP = 'INSERT' THEN
                    UPDATE bookings SET status = 'dipinjam', updated_at = now() WHERE id = NEW.booking_id;
                    RETURN NULL;
                END IF;

                IF OLD.checked_in_at IS NULL AND NEW.checked_in_at IS NOT NULL THEN
                    UPDATE bookings SET status = 'selesai', updated_at = now() WHERE id = NEW.booking_id;

                    IF NEW.late_minutes > fn_rule('late_grace_minutes') THEN
                        INSERT INTO penalty_points (user_id, booking_id, reason, points, note, created_by)
                        VALUES (b.user_id, b.id, 'terlambat', fn_rule('penalty_late_points'),
                                'Terlambat ' || NEW.late_minutes || ' menit', NEW.checked_in_by);
                    END IF;

                    IF NEW.is_damaged THEN
                        INSERT INTO penalty_points (user_id, booking_id, reason, points, note, created_by)
                        VALUES (b.user_id, b.id, 'rusak', fn_rule('penalty_damage_points'), NEW.damage_note, NEW.checked_in_by);
                        UPDATE assets SET status = 'rusak', updated_at = now()
                        WHERE id IN (SELECT asset_id FROM booking_items WHERE booking_id = NEW.booking_id AND asset_id IS NOT NULL);
                    END IF;
                END IF;
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_handovers_after
            AFTER INSERT OR UPDATE ON handovers
            FOR EACH ROW EXECUTE FUNCTION fn_trg_handovers_after();

            CREATE OR REPLACE FUNCTION fn_trg_penalty_points_block() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                v_points integer;
            BEGIN
                SELECT COALESCE(SUM(points), 0) INTO v_points
                FROM penalty_points
                WHERE user_id = NEW.user_id
                  AND created_at >= now() - make_interval(days => fn_rule('block_window_days'));

                IF v_points >= fn_rule('block_threshold') THEN
                    UPDATE users
                    SET blocked_until = GREATEST(COALESCE(blocked_until, now()), now() + make_interval(days => fn_rule('block_duration_days'))),
                        updated_at = now()
                    WHERE id = NEW.user_id;
                END IF;
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_penalty_points_block
            AFTER INSERT ON penalty_points
            FOR EACH ROW EXECUTE FUNCTION fn_trg_penalty_points_block();
        SQL);

        // ------------------------------------------------------------------
        // Perawatan ikut mengunci jadwal ruang/aset
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_trg_maintenances_sync() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                v_key text := CASE WHEN NEW.room_id IS NOT NULL THEN 'room:' || NEW.room_id ELSE 'asset:' || NEW.asset_id END;
                v_conflict record;
            BEGIN
                DELETE FROM occupancies WHERE maintenance_id = NEW.id;

                IF NEW.status IN ('terjadwal', 'berjalan') THEN
                    BEGIN
                        INSERT INTO occupancies (resource_key, room_id, asset_id, source_type, maintenance_id, state, label, period)
                        VALUES (v_key, NEW.room_id, NEW.asset_id, 'perawatan', NEW.id, 'perawatan', NEW.title, NEW.period);
                    EXCEPTION WHEN exclusion_violation THEN
                        SELECT o.label, o.source_type, to_char(lower(o.period) AT TIME ZONE 'Asia/Jakarta', 'DD-MM-YYYY HH24:MI') AS starts
                        INTO v_conflict
                        FROM occupancies o WHERE o.resource_key = v_key AND o.period && NEW.period ORDER BY lower(o.period) LIMIT 1;
                        RAISE EXCEPTION 'Perawatan bentrok dengan % "%" (%).', v_conflict.source_type, v_conflict.label, v_conflict.starts
                            USING ERRCODE = '23P01';
                    END;
                END IF;

                IF NEW.asset_id IS NOT NULL THEN
                    UPDATE assets
                    SET status = CASE
                            WHEN NEW.status = 'berjalan' THEN 'perawatan'
                            WHEN NEW.status IN ('selesai', 'dibatalkan') AND status = 'perawatan' THEN 'tersedia'
                            ELSE status END,
                        updated_at = now()
                    WHERE id = NEW.asset_id;
                END IF;
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_maintenances_sync
            AFTER INSERT OR UPDATE OF status, period, room_id, asset_id, title ON maintenances
            FOR EACH ROW EXECUTE FUNCTION fn_trg_maintenances_sync();
        SQL);

        // ------------------------------------------------------------------
        // Audit log otomatis
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_trg_audit() RETURNS trigger LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            DECLARE
                v_old jsonb := CASE WHEN TG_OP <> 'INSERT' THEN to_jsonb(OLD) END;
                v_new jsonb := CASE WHEN TG_OP <> 'DELETE' THEN to_jsonb(NEW) END;
                v_key text := TG_ARGV[0];
                v_changes jsonb;
            BEGIN
                IF TG_OP = 'UPDATE' THEN
                    SELECT jsonb_object_agg(key, value) INTO v_changes
                    FROM jsonb_each(v_new)
                    WHERE key NOT IN ('updated_at') AND (v_old -> key) IS DISTINCT FROM value;
                    IF v_changes IS NULL THEN
                        RETURN NULL;
                    END IF;
                ELSE
                    v_changes := COALESCE(v_new, v_old);
                END IF;

                INSERT INTO audit_logs (table_name, record_id, action, old_status, new_status, changes, actor_id)
                VALUES (TG_TABLE_NAME, COALESCE(v_new ->> 'id', v_old ->> 'id')::bigint, TG_OP,
                        v_old ->> v_key, v_new ->> v_key, v_changes, fn_ctx_user_id());
                RETURN NULL;
            END $$;

            CREATE TRIGGER trg_audit_bookings AFTER INSERT OR UPDATE OR DELETE ON bookings FOR EACH ROW EXECUTE FUNCTION fn_trg_audit('status');
            CREATE TRIGGER trg_audit_approvals AFTER INSERT OR UPDATE OR DELETE ON approvals FOR EACH ROW EXECUTE FUNCTION fn_trg_audit('decision');
            CREATE TRIGGER trg_audit_handovers AFTER INSERT OR UPDATE OR DELETE ON handovers FOR EACH ROW EXECUTE FUNCTION fn_trg_audit('late_minutes');
            CREATE TRIGGER trg_audit_maintenances AFTER INSERT OR UPDATE OR DELETE ON maintenances FOR EACH ROW EXECUTE FUNCTION fn_trg_audit('status');
            CREATE TRIGGER trg_audit_waitlists AFTER INSERT OR UPDATE OR DELETE ON waitlists FOR EACH ROW EXECUTE FUNCTION fn_trg_audit('status');
            CREATE TRIGGER trg_audit_penalty_points AFTER INSERT OR UPDATE OR DELETE ON penalty_points FOR EACH ROW EXECUTE FUNCTION fn_trg_audit('reason');
        SQL);

        // ------------------------------------------------------------------
        // Pekerjaan terjadwal (cron)
        // ------------------------------------------------------------------
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_expire_pending_bookings() RETURNS integer
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            DECLARE
                v_count integer;
            BEGIN
                UPDATE bookings SET status = 'kedaluwarsa', updated_at = now()
                WHERE (status IN ('diajukan', 'disetujui_1') AND expires_at < now())
                   OR (status = 'disetujui' AND lower(period) + interval '1 hour' < now()
                       AND NOT EXISTS (SELECT 1 FROM handovers h WHERE h.booking_id = bookings.id))
                   OR (status = 'draft' AND lower(period) < now()
                       AND EXISTS (SELECT 1 FROM waitlists w WHERE w.booking_id = bookings.id AND w.status = 'menunggu'));
                GET DIAGNOSTICS v_count = ROW_COUNT;
                RETURN v_count;
            END $$;

            CREATE OR REPLACE FUNCTION fn_mark_overdue_bookings() RETURNS integer
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = public AS $$
            DECLARE
                v_count integer;
            BEGIN
                UPDATE bookings SET status = 'terlambat', updated_at = now()
                WHERE status = 'dipinjam' AND upper(period) < now();
                GET DIAGNOSTICS v_count = ROW_COUNT;
                RETURN v_count;
            END $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_audit_bookings ON bookings;
            DROP TRIGGER IF EXISTS trg_audit_approvals ON approvals;
            DROP TRIGGER IF EXISTS trg_audit_handovers ON handovers;
            DROP TRIGGER IF EXISTS trg_audit_maintenances ON maintenances;
            DROP TRIGGER IF EXISTS trg_audit_waitlists ON waitlists;
            DROP TRIGGER IF EXISTS trg_audit_penalty_points ON penalty_points;
            DROP TRIGGER IF EXISTS trg_maintenances_sync ON maintenances;
            DROP TRIGGER IF EXISTS trg_penalty_points_block ON penalty_points;
            DROP TRIGGER IF EXISTS trg_handovers_after ON handovers;
            DROP TRIGGER IF EXISTS trg_handovers_before ON handovers;
            DROP TRIGGER IF EXISTS trg_approvals_after ON approvals;
            DROP TRIGGER IF EXISTS trg_approvals_before ON approvals;
            DROP TRIGGER IF EXISTS trg_bookings_after ON bookings;
            DROP TRIGGER IF EXISTS trg_bookings_before ON bookings;
            DROP TRIGGER IF EXISTS trg_booking_items_after ON booking_items;
            DROP TRIGGER IF EXISTS trg_booking_items_before ON booking_items;
            DROP TRIGGER IF EXISTS trg_calendar_exceptions_reexpand ON academic_calendar_exceptions;
            DROP TRIGGER IF EXISTS trg_course_schedules_expand ON course_schedules;
            ALTER TABLE bookings ALTER COLUMN code DROP DEFAULT;
        SQL);

        foreach ([
            'fn_mark_overdue_bookings()', 'fn_expire_pending_bookings()', 'fn_trg_audit()', 'fn_trg_maintenances_sync()',
            'fn_trg_penalty_points_block()', 'fn_trg_handovers_after()', 'fn_trg_handovers_before()', 'fn_trg_approvals_after()',
            'fn_trg_approvals_before()', 'fn_trg_bookings_after()', 'fn_promote_waitlist(bigint)', 'fn_trg_bookings_before()',
            'fn_trg_booking_items_after()', 'fn_trg_booking_items_before()', 'fn_occupy_booking_item(bigint)',
            'fn_check_stock(bigint, tstzrange, integer, bigint)', 'fn_stock_remaining(bigint, tstzrange)', 'fn_trg_calendar_exceptions_reexpand()', 'fn_trg_course_schedules_expand()',
            'fn_expand_course_schedules(bigint)', 'fn_expand_course_schedule(bigint)', 'fn_new_booking_code()',
            'fn_booking_transition_allowed(text, text)', 'fn_occupancy_state(text)', 'fn_booking_is_active(text)',
            'fn_wib_range(date, time, time)', 'fn_rule(text)', 'fn_ctx_can_manage(bigint)', 'fn_ctx_sees_all()',
            'fn_ctx_unit_ids()', 'fn_ctx_user_id()', 'fn_ctx_role()',
        ] as $function) {
            DB::unprepared("DROP FUNCTION IF EXISTS {$function}");
        }
    }
};
