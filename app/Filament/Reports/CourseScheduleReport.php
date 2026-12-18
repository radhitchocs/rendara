<?php

namespace App\Filament\Reports;

class CourseScheduleReport extends Report
{
    public function key(): string
    {
        return 'jadwal-kuliah';
    }

    public function title(): string
    {
        return 'Jadwal Kuliah';
    }

    public function description(): string
    {
        return 'Jadwal kuliah mingguan per ruang dan jumlah pertemuan pada periode ini (libur, UTS, dan UAS sudah dilewati).';
    }

    protected function functionName(): string
    {
        return 'fn_report_course_schedule';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('semester_name', 'Semester', 'text', 16),
            new ReportColumn('day_name', 'Hari', 'text', 9),
            new ReportColumn('time_range', 'Jam', 'text', 12),
            new ReportColumn('room_code', 'Kode ruang', 'text', 16),
            new ReportColumn('room_name', 'Ruang', 'text', 24),
            new ReportColumn('floor_name', 'Lantai', 'text', 10),
            new ReportColumn('course_code', 'Kode MK', 'text', 10),
            new ReportColumn('course_name', 'Mata kuliah', 'text', 32),
            new ReportColumn('class_name', 'Kelas', 'text', 7),
            new ReportColumn('lecturer', 'Dosen', 'text', 22),
            new ReportColumn('study_program', 'Prodi', 'text', 18),
            new ReportColumn('weekly_hours', 'Jam/minggu', 'decimal', 11),
            new ReportColumn('sessions', 'Pertemuan', 'int', 10),
        ];
    }

    protected function summary(array $rows): array
    {
        $rows = collect($rows);

        return [
            ['label' => 'Jadwal mingguan', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Ruang dipakai', 'value' => $rows->pluck('room_code')->unique()->count(), 'type' => 'int'],
            ['label' => 'Total jam per minggu', 'value' => round($rows->sum('weekly_hours'), 1), 'type' => 'decimal'],
            ['label' => 'Pertemuan di periode ini', 'value' => $rows->sum('sessions'), 'type' => 'int'],
        ];
    }
}
