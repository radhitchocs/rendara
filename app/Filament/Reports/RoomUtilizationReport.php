<?php

namespace App\Filament\Reports;

class RoomUtilizationReport extends Report
{
    public function key(): string
    {
        return 'utilisasi-ruang';
    }

    public function title(): string
    {
        return 'Utilisasi Ruang';
    }

    public function description(): string
    {
        return 'Jam kuliah + peminjaman dibanding jam operasional (14 jam/hari) per ruang, dengan peringkat dan jam puncak.';
    }

    protected function functionName(): string
    {
        return 'fn_report_room_utilization';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('utilization_rank', 'Peringkat', 'int', 10),
            new ReportColumn('room_code', 'Kode', 'text', 14),
            new ReportColumn('room_name', 'Ruang', 'text', 26),
            new ReportColumn('floor_name', 'Lantai', 'text', 10),
            new ReportColumn('capacity', 'Kapasitas', 'int', 10),
            new ReportColumn('available_hours', 'Jam tersedia', 'decimal', 12),
            new ReportColumn('course_hours', 'Jam kuliah', 'decimal', 11),
            new ReportColumn('booking_hours', 'Jam dipinjam', 'decimal', 12),
            new ReportColumn('maintenance_hours', 'Jam perawatan', 'decimal', 13),
            new ReportColumn('utilization_pct', 'Utilisasi', 'percent', 11),
            new ReportColumn('peak_hour', 'Jam puncak', 'text', 11),
        ];
    }

    protected function summary(array $rows): array
    {
        $rows = collect($rows);
        $available = $rows->sum('available_hours');

        return [
            ['label' => 'Ruang dianalisis', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Utilisasi rata-rata', 'value' => $available ? round(100 * ($rows->sum('course_hours') + $rows->sum('booking_hours')) / $available, 1) : 0, 'type' => 'percent'],
            ['label' => 'Ruang terpadat', 'value' => $rows->first()['room_name'] ?? '-', 'type' => 'text'],
            ['label' => 'Ruang < 10% terpakai', 'value' => $rows->where('utilization_pct', '<', 10)->count(), 'type' => 'int'],
            ['label' => 'Total jam dipinjam', 'value' => round($rows->sum('booking_hours'), 1), 'type' => 'decimal'],
        ];
    }
}
