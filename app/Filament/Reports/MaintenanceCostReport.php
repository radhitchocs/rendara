<?php

namespace App\Filament\Reports;

class MaintenanceCostReport extends Report
{
    public function key(): string
    {
        return 'biaya-perawatan';
    }

    public function title(): string
    {
        return 'Biaya Perawatan';
    }

    public function description(): string
    {
        return 'Biaya dan lama tidak terpakai per ruang/aset per bulan, dengan biaya kumulatif (SUM OVER).';
    }

    protected function functionName(): string
    {
        return 'fn_report_maintenance_cost';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('month_label', 'Bulan', 'text', 10),
            new ReportColumn('target_name', 'Ruang / aset', 'text', 28),
            new ReportColumn('target_type', 'Jenis', 'text', 8),
            new ReportColumn('jobs', 'Pekerjaan', 'int', 10),
            new ReportColumn('cost', 'Biaya', 'money', 15),
            new ReportColumn('downtime_hours', 'Tidak terpakai (jam)', 'decimal', 18),
            new ReportColumn('cumulative_cost', 'Kumulatif', 'money', 16),
        ];
    }

    protected function summary(array $rows): array
    {
        $rows = collect($rows);

        return [
            ['label' => 'Total biaya', 'value' => $rows->sum('cost'), 'type' => 'money'],
            ['label' => 'Jumlah pekerjaan', 'value' => $rows->sum('jobs'), 'type' => 'int'],
            ['label' => 'Total jam tidak terpakai', 'value' => round($rows->sum('downtime_hours'), 1), 'type' => 'decimal'],
        ];
    }
}
