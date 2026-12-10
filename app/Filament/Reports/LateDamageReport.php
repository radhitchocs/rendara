<?php

namespace App\Filament\Reports;

class LateDamageReport extends Report
{
    public function key(): string
    {
        return 'keterlambatan-kerusakan';
    }

    public function title(): string
    {
        return 'Keterlambatan & Kerusakan';
    }

    public function description(): string
    {
        return 'Pengembalian, keterlambatan, kerusakan, dan poin sanksi per peminjam (peringkat DENSE_RANK).';
    }

    protected function functionName(): string
    {
        return 'fn_report_late_damage';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('points_rank', 'Peringkat', 'int', 10),
            new ReportColumn('borrower_name', 'Peminjam', 'text', 28),
            new ReportColumn('borrower_role', 'Peran', 'text', 11),
            new ReportColumn('returns', 'Pengembalian', 'int', 12),
            new ReportColumn('late_returns', 'Terlambat', 'int', 10),
            new ReportColumn('avg_late_minutes', 'Rata-rata telat (menit)', 'int', 18),
            new ReportColumn('damaged', 'Rusak', 'int', 8),
            new ReportColumn('penalty_points', 'Poin', 'int', 8),
            new ReportColumn('blocked_until', 'Diblokir sampai', 'text', 14),
        ];
    }

    protected function summary(array $rows): array
    {
        $rows = collect($rows);

        return [
            ['label' => 'Pengembalian', 'value' => $rows->sum('returns'), 'type' => 'int'],
            ['label' => 'Terlambat', 'value' => $rows->sum('late_returns'), 'type' => 'int'],
            ['label' => 'Rusak', 'value' => $rows->sum('damaged'), 'type' => 'int'],
            ['label' => 'Akun diblokir', 'value' => $rows->where('blocked_until', '!=', '-')->count(), 'type' => 'int'],
        ];
    }
}
