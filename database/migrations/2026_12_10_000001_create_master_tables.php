<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Master lokasi & aset: unit pengelola → gedung → lantai → ruang, fasilitas, aset ber-nomor seri,
 * dan stok alat berjumlah. Semua aturan dasar (jenis, kapasitas, tingkat persetujuan) dijaga CHECK.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 20);
            $table->foreignId('parent_id')->nullable()->constrained('units')->nullOnDelete();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE units ADD CONSTRAINT units_type_check CHECK (type IN ('fakultas', 'tata_usaha', 'pimpinan', 'prodi', 'lab', 'lainnya'))");

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('role')->constrained('units')->restrictOnDelete();
        });
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_unit_required_check CHECK (role NOT IN ('laboran', 'tu') OR unit_id IS NOT NULL)");

        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('short_name', 40)->nullable();
            $table->text('address')->nullable();
            $table->time('opens_at')->default('07:00');
            $table->time('closes_at')->default('21:00');
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE buildings ADD CONSTRAINT buildings_hours_check CHECK (opens_at < closes_at)');

        Schema::create('floors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->smallInteger('number');
            $table->string('name');
            $table->jsonb('plan_json')->nullable();
            $table->timestamps();
            $table->unique(['building_id', 'number']);
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('floor_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('room_type', 20);
            $table->integer('capacity')->nullable();
            $table->boolean('is_bookable')->default(true);
            $table->smallInteger('approval_levels')->default(1);
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->index('floor_id');
            $table->index('unit_id');
        });
        DB::statement("ALTER TABLE rooms ADD CONSTRAINT rooms_type_check CHECK (room_type IN ('kelas', 'lab', 'seminar', 'kantor', 'perpustakaan', 'toilet', 'teknis', 'lainnya'))");
        DB::statement('ALTER TABLE rooms ADD CONSTRAINT rooms_capacity_check CHECK (capacity IS NULL OR capacity > 0)');
        DB::statement('ALTER TABLE rooms ADD CONSTRAINT rooms_approval_levels_check CHECK (approval_levels IN (1, 2))');
        DB::statement('ALTER TABLE rooms ADD CONSTRAINT rooms_bookable_check CHECK (NOT is_bookable OR (unit_id IS NOT NULL AND capacity IS NOT NULL))');

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('icon', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('room_facility', function (Blueprint $table) {
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('quantity')->default(1);
            $table->primary(['room_id', 'facility_id']);
        });
        DB::statement('ALTER TABLE room_facility ADD CONSTRAINT room_facility_quantity_check CHECK (quantity > 0)');

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('category', 40);
            $table->string('brand', 60)->nullable();
            $table->string('serial_number', 80)->nullable();
            $table->string('status', 20)->default('tersedia');
            $table->smallInteger('approval_levels')->default(1);
            $table->decimal('estimated_value', 14, 2)->nullable();
            $table->boolean('is_bookable')->default(true);
            $table->boolean('is_verified')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('unit_id');
        });
        DB::statement("ALTER TABLE assets ADD CONSTRAINT assets_status_check CHECK (status IN ('tersedia', 'dipinjam', 'perawatan', 'rusak'))");
        DB::statement('ALTER TABLE assets ADD CONSTRAINT assets_approval_levels_check CHECK (approval_levels IN (1, 2))');

        Schema::create('asset_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name');
            $table->string('category', 40);
            $table->integer('quantity');
            $table->string('unit_label', 20)->default('buah');
            $table->smallInteger('approval_levels')->default(1);
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->index('unit_id');
        });
        DB::statement('ALTER TABLE asset_stocks ADD CONSTRAINT asset_stocks_quantity_check CHECK (quantity >= 0)');
        DB::statement('ALTER TABLE asset_stocks ADD CONSTRAINT asset_stocks_approval_levels_check CHECK (approval_levels IN (1, 2))');
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_stocks');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('room_facility');
        Schema::dropIfExists('facilities');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('floors');
        Schema::dropIfExists('buildings');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
        });
        Schema::dropIfExists('units');
    }
};
