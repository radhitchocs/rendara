<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi peminjaman: bookings + booking_items, persetujuan bertingkat, serah-terima, daftar tunggu,
 * poin sanksi, perawatan, audit log, dan occupancies — satu-satunya tabel pengunci jadwal
 * (EXCLUDE resource_key =, period &&) untuk slot kuliah, item peminjaman, dan perawatan.
 */
return new class extends Migration
{
    /** Jam operasional gedung (WIB), slot kelipatan 30 menit, dalam satu hari. */
    private const OPERATING_HOURS = "(lower(period) AT TIME ZONE 'Asia/Jakarta')::date = (upper(period) AT TIME ZONE 'Asia/Jakarta')::date
        AND (lower(period) AT TIME ZONE 'Asia/Jakarta')::time >= '07:00'
        AND (upper(period) AT TIME ZONE 'Asia/Jakarta')::time <= '21:00'
        AND EXTRACT(MINUTE FROM lower(period) AT TIME ZONE 'Asia/Jakarta')::int % 30 = 0
        AND EXTRACT(MINUTE FROM upper(period) AT TIME ZONE 'Asia/Jakarta')::int % 30 = 0";

    public function up(): void
    {
        Schema::create('rule_settings', function (Blueprint $table) {
            $table->string('key', 50)->primary();
            $table->integer('value');
            $table->string('description');
        });
        DB::table('rule_settings')->insert([
            ['key' => 'penalty_late_points', 'value' => 3, 'description' => 'Poin sanksi untuk pengembalian terlambat'],
            ['key' => 'penalty_damage_points', 'value' => 5, 'description' => 'Poin sanksi untuk kerusakan'],
            ['key' => 'late_grace_minutes', 'value' => 15, 'description' => 'Toleransi keterlambatan (menit)'],
            ['key' => 'block_threshold', 'value' => 10, 'description' => 'Total poin yang memicu blokir'],
            ['key' => 'block_window_days', 'value' => 90, 'description' => 'Jendela penghitungan poin (hari)'],
            ['key' => 'block_duration_days', 'value' => 30, 'description' => 'Lama blokir (hari)'],
            ['key' => 'approval_expire_hours', 'value' => 48, 'description' => 'Batas waktu persetujuan sebelum kedaluwarsa (jam)'],
        ]);

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->string('purpose');
            $table->text('description')->nullable();
            $table->string('organization')->nullable();
            $table->integer('participants')->default(1);
            $table->string('status', 20)->default('draft');
            $table->smallInteger('required_levels')->default(1);
            $table->string('letter_path')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestamps();
            $table->index(['unit_id', 'status']);
            $table->index('user_id');
        });
        DB::statement('ALTER TABLE bookings ADD COLUMN period tstzrange NOT NULL');
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_status_check CHECK (status IN ('draft', 'diajukan', 'disetujui_1', 'disetujui', 'dipinjam', 'selesai', 'ditolak', 'dibatalkan', 'kedaluwarsa', 'terlambat'))");
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_participants_check CHECK (participants > 0)');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_levels_check CHECK (required_levels IN (1, 2))');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_period_check CHECK (NOT isempty(period) AND NOT lower_inf(period) AND NOT upper_inf(period))');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_operating_hours CHECK ('.self::OPERATING_HOURS.')');
        DB::statement('CREATE INDEX bookings_period_gist ON bookings USING gist (period)');

        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 10);
            $table->foreignId('room_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('asset_stock_id')->nullable()->constrained()->restrictOnDelete();
            $table->integer('quantity')->default(1);
            $table->timestamps();
            $table->index('booking_id');
            $table->index('asset_stock_id');
        });
        DB::statement("ALTER TABLE booking_items ADD CONSTRAINT booking_items_target_check CHECK (
            num_nonnulls(room_id, asset_id, asset_stock_id) = 1
            AND ((item_type = 'ruang' AND room_id IS NOT NULL) OR (item_type = 'aset' AND asset_id IS NOT NULL) OR (item_type = 'stok' AND asset_stock_id IS NOT NULL))
        )");
        DB::statement("ALTER TABLE booking_items ADD CONSTRAINT booking_items_quantity_check CHECK (quantity > 0 AND (item_type = 'stok' OR quantity = 1))");

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('level');
            $table->string('approver_role', 20);
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 20)->default('menunggu');
            $table->text('note')->nullable();
            $table->timestampTz('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['booking_id', 'level']);
            $table->index(['decision', 'created_at']);
        });
        DB::statement('ALTER TABLE approvals ADD CONSTRAINT approvals_level_check CHECK (level IN (1, 2))');
        DB::statement("ALTER TABLE approvals ADD CONSTRAINT approvals_role_check CHECK (approver_role IN ('pengelola', 'pimpinan'))");
        DB::statement("ALTER TABLE approvals ADD CONSTRAINT approvals_decision_check CHECK (decision IN ('menunggu', 'disetujui', 'ditolak', 'dibatalkan'))");

        Schema::create('handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestampTz('checked_out_at');
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('condition_out')->default('{}');
            $table->text('notes_out')->nullable();
            $table->string('photo_out_path')->nullable();
            $table->timestampTz('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('condition_in')->nullable();
            $table->text('notes_in')->nullable();
            $table->string('photo_in_path')->nullable();
            $table->boolean('is_damaged')->default(false);
            $table->text('damage_note')->nullable();
            $table->integer('late_minutes')->default(0);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE handovers ADD CONSTRAINT handovers_dates_check CHECK (checked_in_at IS NULL OR checked_in_at >= checked_out_at)');

        Schema::create('waitlists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('menunggu');
            $table->timestampTz('promoted_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
        DB::statement("ALTER TABLE waitlists ADD CONSTRAINT waitlists_status_check CHECK (status IN ('menunggu', 'dinaikkan', 'batal', 'kedaluwarsa'))");

        Schema::create('penalty_points', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reason', 20);
            $table->smallInteger('points');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['user_id', 'created_at']);
        });
        DB::statement("ALTER TABLE penalty_points ADD CONSTRAINT penalty_points_reason_check CHECK (reason IN ('terlambat', 'rusak', 'tidak_hadir', 'lainnya'))");
        DB::statement('ALTER TABLE penalty_points ADD CONSTRAINT penalty_points_points_check CHECK (points > 0)');

        Schema::create('maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('cost', 14, 2)->default(0);
            $table->string('status', 20)->default('terjadwal');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('unit_id');
        });
        DB::statement('ALTER TABLE maintenances ADD COLUMN period tstzrange NOT NULL');
        DB::statement('ALTER TABLE maintenances ADD CONSTRAINT maintenances_target_check CHECK (num_nonnulls(room_id, asset_id) = 1)');
        DB::statement('ALTER TABLE maintenances ADD CONSTRAINT maintenances_cost_check CHECK (cost >= 0)');
        DB::statement('ALTER TABLE maintenances ADD CONSTRAINT maintenances_period_check CHECK (NOT isempty(period) AND NOT lower_inf(period) AND NOT upper_inf(period))');
        DB::statement("ALTER TABLE maintenances ADD CONSTRAINT maintenances_status_check CHECK (status IN ('terjadwal', 'berjalan', 'selesai', 'dibatalkan'))");

        Schema::create('occupancies', function (Blueprint $table) {
            $table->id();
            $table->string('resource_key', 40);
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source_type', 20);
            $table->foreignId('course_schedule_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('booking_item_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('maintenance_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('state', 20);
            $table->string('label')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index('course_schedule_id');
            $table->index('booking_id');
            $table->index('maintenance_id');
        });
        DB::statement('ALTER TABLE occupancies ADD COLUMN period tstzrange NOT NULL');
        DB::statement("ALTER TABLE occupancies ADD CONSTRAINT occupancies_source_check CHECK (
            (source_type = 'kuliah' AND course_schedule_id IS NOT NULL AND num_nonnulls(booking_item_id, maintenance_id) = 0)
            OR (source_type = 'peminjaman' AND booking_item_id IS NOT NULL AND booking_id IS NOT NULL AND num_nonnulls(course_schedule_id, maintenance_id) = 0)
            OR (source_type = 'perawatan' AND maintenance_id IS NOT NULL AND num_nonnulls(course_schedule_id, booking_item_id) = 0)
        )");
        DB::statement("ALTER TABLE occupancies ADD CONSTRAINT occupancies_resource_check CHECK (
            num_nonnulls(room_id, asset_id) = 1
            AND resource_key = CASE WHEN room_id IS NOT NULL THEN 'room:' || room_id ELSE 'asset:' || asset_id END
        )");
        DB::statement("ALTER TABLE occupancies ADD CONSTRAINT occupancies_state_check CHECK (state IN ('kuliah', 'menunggu', 'disetujui', 'dipinjam', 'selesai', 'perawatan'))");
        DB::statement("ALTER TABLE occupancies ADD CONSTRAINT occupancies_operating_hours CHECK (source_type = 'perawatan' OR (".self::OPERATING_HOURS.'))');
        // Pengunci tunggal: satu ruang/aset tidak boleh punya dua pemakaian yang beririsan
        DB::statement('ALTER TABLE occupancies ADD CONSTRAINT occupancies_no_overlap EXCLUDE USING gist (resource_key WITH =, period WITH &&)');

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('table_name', 40);
            $table->unsignedBigInteger('record_id');
            $table->string('action', 10);
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->jsonb('changes')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'occupancies', 'maintenances', 'penalty_points', 'waitlists', 'handovers', 'approvals', 'booking_items', 'bookings', 'rule_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
