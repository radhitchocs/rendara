<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Semester, kalender akademik (libur/UTS/UAS), dan jadwal kuliah mingguan. Jadwal dibentangkan
 * menjadi slot nyata di tabel occupancies oleh fn_expand_course_schedule (migrasi mesin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE semesters ADD CONSTRAINT semesters_dates_check CHECK (ends_on >= starts_on)');
        // Dua semester tidak boleh beririsan; hanya satu yang aktif
        DB::statement("ALTER TABLE semesters ADD CONSTRAINT semesters_no_overlap EXCLUDE USING gist (daterange(starts_on, ends_on, '[]') WITH &&)");
        DB::statement('CREATE UNIQUE INDEX semesters_single_active ON semesters (is_active) WHERE is_active');

        Schema::create('academic_calendar_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind', 20);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('blocks_courses')->default(true);
            $table->timestamps();
        });
        DB::statement("ALTER TABLE academic_calendar_exceptions ADD CONSTRAINT ace_kind_check CHECK (kind IN ('libur', 'uts', 'uas', 'lainnya'))");
        DB::statement('ALTER TABLE academic_calendar_exceptions ADD CONSTRAINT ace_dates_check CHECK (ends_on >= starts_on)');

        Schema::create('course_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->string('course_code', 20)->nullable();
            $table->string('course_name');
            $table->string('class_name', 20)->nullable();
            $table->string('lecturer')->nullable();
            $table->string('study_program', 60)->nullable();
            $table->smallInteger('day_of_week');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->index(['semester_id', 'room_id']);
        });
        DB::statement('ALTER TABLE course_schedules ADD CONSTRAINT course_schedules_day_check CHECK (day_of_week BETWEEN 1 AND 7)');
        DB::statement("ALTER TABLE course_schedules ADD CONSTRAINT course_schedules_time_check CHECK (starts_at < ends_at AND starts_at >= '07:00' AND ends_at <= '21:00')");
    }

    public function down(): void
    {
        Schema::dropIfExists('course_schedules');
        Schema::dropIfExists('academic_calendar_exceptions');
        Schema::dropIfExists('semesters');
    }
};
