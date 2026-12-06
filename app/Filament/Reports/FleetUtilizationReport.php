<?php

namespace App\Filament\Reports;

class FleetUtilizationReport extends Report
{
    public function key(): string
    {
        return 'utilisasi';
    }

    public function title(): string
    {
        return 'Utilisasi Armada';
    }

    public function description(): string
    {
        return 'Persentase hari tersewa tiap kendaraan dalam periode, hari perawatan, hari menganggur, dan peringkat.';
    }

    protected function functionName(): string
    {
        return 'fn_report_fleet_utilization';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('utilization_rank', 'Peringkat', 'int', 10),
            new ReportColumn('plate_number', 'Plat', 'text', 13),
            new ReportColumn('vehicle_label', 'Kendaraan', 'text', 26),
            new ReportColumn('category_name', 'Kategori', 'text', 18),
            new ReportColumn('partner_name', 'Mitra', 'text', 24),
            new ReportColumn('period_days', 'Hari Periode', 'int', 12),
            new ReportColumn('rented_days', 'Hari Tersewa', 'int', 12),
            new ReportColumn('maintenance_days', 'Hari Perawatan', 'int', 14),
            new ReportColumn('idle_days', 'Hari Menganggur', 'int', 15),
            new ReportColumn('utilization_pct', 'Utilisasi', 'percent', 11),
            new ReportColumn('rental_value', 'Nilai Sewa', 'money', 16),
        ];
    }

    protected function summary(array $rows): array
    {
        $capacity = array_sum(array_column($rows, 'period_days'));
        $rented = array_sum(array_column($rows, 'rented_days'));

        return [
            ['label' => 'Jumlah kendaraan', 'value' => count($rows), 'type' => 'int'],
            ['label' => 'Utilisasi rata-rata', 'value' => $capacity ? round(100 * $rented / $capacity, 1) : 0, 'type' => 'percent'],
            ['label' => 'Kendaraan tidak tersewa sama sekali', 'value' => count(array_filter($rows, fn (array $row): bool => $row['rented_days'] === 0)), 'type' => 'int'],
            ['label' => 'Total nilai sewa', 'value' => $this->sum($rows, 'rental_value'), 'type' => 'money'],
        ];
    }
}
