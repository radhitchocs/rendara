<?php

namespace App\Filament\Reports;

class ApprovalDurationReport extends Report
{
    public function key(): string
    {
        return 'lama-persetujuan';
    }

    public function title(): string
    {
        return 'Lama Persetujuan';
    }

    public function description(): string
    {
        return 'Jumlah keputusan, rasio tolak, rata-rata, median, dan persentil 90 lama persetujuan per unit & tingkat.';
    }

    protected function functionName(): string
    {
        return 'fn_report_approval_duration';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('unit_name', 'Unit', 'text', 24),
            new ReportColumn('level_label', 'Tingkat', 'text', 10),
            new ReportColumn('decided', 'Diputuskan', 'int', 11),
            new ReportColumn('approved', 'Disetujui', 'int', 10),
            new ReportColumn('rejected', 'Ditolak', 'int', 9),
            new ReportColumn('rejection_pct', 'Rasio tolak', 'percent', 11),
            new ReportColumn('avg_hours', 'Rata-rata (jam)', 'decimal', 14),
            new ReportColumn('median_hours', 'Median (jam)', 'decimal', 12),
            new ReportColumn('p90_hours', 'P90 (jam)', 'decimal', 10),
        ];
    }

    protected function summary(array $rows): array
    {
        $total = collect($rows)->firstWhere('is_total', true) ?? [];

        return [
            ['label' => 'Total keputusan', 'value' => $total['decided'] ?? 0, 'type' => 'int'],
            ['label' => 'Median lama persetujuan (jam)', 'value' => $total['median_hours'] ?? 0, 'type' => 'decimal'],
            ['label' => 'Rasio ditolak', 'value' => $total['rejection_pct'] ?? 0, 'type' => 'percent'],
        ];
    }
}
