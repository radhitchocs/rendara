<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Dua laporan daftar (bukan rekap) untuk diekspor: riwayat setiap pengajuan dan jadwal kuliah per ruang.
 * Sama seperti fn_report_* lain: SECURITY INVOKER, jadi RLS membatasi baris sesuai peran pemanggil.
 */
return new class extends Migration
{
    public function up(): void
    {
        // 8. Riwayat peminjaman: satu baris per pengajuan, isi ruang/alat dan pemberi keputusan digabung string_agg
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_booking_history(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                booking_code varchar, booking_date date, time_range text, borrower_name varchar, borrower_role varchar,
                organization varchar, unit_name varchar, items text, purpose varchar, participants integer,
                status_label text, decided_by text, submitted_at text
            )
            LANGUAGE sql STABLE AS $$
                SELECT b.code,
                       (lower(b.period) AT TIME ZONE 'Asia/Jakarta')::date,
                       to_char(lower(b.period) AT TIME ZONE 'Asia/Jakarta', 'HH24.MI') || '–'
                           || to_char(upper(b.period) AT TIME ZONE 'Asia/Jakarta', 'HH24.MI'),
                       u.name, u.role, b.organization, un.name,
                       (SELECT string_agg(COALESCE(r.name, a.name, s.name || ' ×' || bi.quantity), ', ' ORDER BY bi.id)
                          FROM booking_items bi
                          LEFT JOIN rooms r ON r.id = bi.room_id
                          LEFT JOIN assets a ON a.id = bi.asset_id
                          LEFT JOIN asset_stocks s ON s.id = bi.asset_stock_id
                         WHERE bi.booking_id = b.id),
                       b.purpose, b.participants,
                       CASE b.status
                           WHEN 'draft' THEN 'Daftar tunggu'
                           WHEN 'diajukan' THEN 'Menunggu persetujuan'
                           WHEN 'disetujui_1' THEN 'Disetujui tingkat 1'
                           WHEN 'disetujui' THEN 'Disetujui'
                           WHEN 'dipinjam' THEN 'Sedang dipinjam'
                           WHEN 'selesai' THEN 'Selesai'
                           WHEN 'ditolak' THEN 'Ditolak'
                           WHEN 'dibatalkan' THEN 'Dibatalkan'
                           WHEN 'kedaluwarsa' THEN 'Kedaluwarsa'
                           WHEN 'terlambat' THEN 'Terlambat dikembalikan'
                           ELSE b.status
                       END,
                       COALESCE((SELECT string_agg('Tk ' || ap.level || ': ' || approver.name || ' (' || ap.decision || ')', '; ' ORDER BY ap.level)
                                   FROM approvals ap
                                   JOIN users approver ON approver.id = ap.approver_id
                                  WHERE ap.booking_id = b.id AND ap.decision IN ('disetujui', 'ditolak')), '-'),
                       COALESCE(to_char(b.submitted_at AT TIME ZONE 'Asia/Jakarta', 'DD-MM-YYYY HH24.MI'), '-')
                FROM bookings b
                JOIN users u ON u.id = b.user_id
                JOIN units un ON un.id = b.unit_id
                WHERE (lower(b.period) AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end
                  AND (p_unit_id IS NULL OR b.unit_id = p_unit_id)
                ORDER BY lower(b.period), b.code;
            $$;
        SQL);

        // 9. Jadwal kuliah: jadwal mingguan semester yang beririsan dengan periode, plus jumlah pertemuan
        //    yang benar-benar mengunci ruang di periode itu (dari occupancies, sudah melewati libur/UTS/UAS)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_report_course_schedule(p_start date, p_end date, p_unit_id bigint DEFAULT NULL)
            RETURNS TABLE (
                semester_name varchar, day_name text, time_range text, room_code varchar, room_name varchar, floor_name varchar,
                course_code varchar, course_name varchar, class_name varchar, lecturer varchar, study_program varchar,
                weekly_hours numeric, sessions bigint
            )
            LANGUAGE sql STABLE AS $$
                SELECT sm.name,
                       (ARRAY['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])[cs.day_of_week],
                       to_char(cs.starts_at, 'HH24.MI') || '–' || to_char(cs.ends_at, 'HH24.MI'),
                       r.code, r.name, f.name,
                       cs.course_code, cs.course_name, cs.class_name, cs.lecturer, cs.study_program,
                       round(EXTRACT(EPOCH FROM cs.ends_at - cs.starts_at) / 3600.0, 1),
                       (SELECT COUNT(*)
                          FROM occupancies o
                         WHERE o.course_schedule_id = cs.id
                           AND (lower(o.period) AT TIME ZONE 'Asia/Jakarta')::date BETWEEN p_start AND p_end)
                FROM course_schedules cs
                JOIN semesters sm ON sm.id = cs.semester_id
                JOIN rooms r ON r.id = cs.room_id
                JOIN floors f ON f.id = r.floor_id
                WHERE daterange(sm.starts_on, sm.ends_on, '[]') && daterange(p_start, p_end, '[]')
                  AND (p_unit_id IS NULL OR r.unit_id = p_unit_id)
                ORDER BY cs.day_of_week, cs.starts_at, r.code;
            $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP FUNCTION IF EXISTS fn_report_booking_history(date, date, bigint)');
        DB::unprepared('DROP FUNCTION IF EXISTS fn_report_course_schedule(date, date, bigint)');
    }
};
