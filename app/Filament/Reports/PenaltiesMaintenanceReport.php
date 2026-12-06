<?php

namespace App\Filament\Reports;

class PenaltiesMaintenanceReport extends Report
{
    public function key(): string
    {
        return 'denda-perawatan';
    }

    public function title(): string
    {
        return 'Denda & Perawatan';
    }

    public function description(): string
    {
        return 'Denda per jenis dan biaya perawatan per kendaraan, ditutup laba kotor (pendapatan terverifikasi − biaya perawatan).';
    }

    protected function functionName(): string
    {
        return 'fn_report_penalties_maintenance';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('plate_number', 'Plat', 'text', 13),
            new ReportColumn('vehicle_label', 'Kendaraan', 'text', 26),
            new ReportColumn('partner_name', 'Mitra', 'text', 24),
            new ReportColumn('late_amount', 'Denda Telat', 'money', 14),
            new ReportColumn('damage_amount', 'Denda Rusak', 'money', 14),
            new ReportColumn('fuel_amount', 'Denda BBM', 'money', 13),
            new ReportColumn('other_amount', 'Denda Lain', 'money', 13),
            new ReportColumn('penalty_total', 'Total Denda', 'money', 15),
            new ReportColumn('maintenance_jobs', 'Servis', 'int', 8),
            new ReportColumn('maintenance_cost', 'Biaya Perawatan', 'money', 16),
            new ReportColumn('maintenance_days', 'Hari Rawat', 'int', 11),
            new ReportColumn('revenue_total', 'Pendapatan', 'money', 16),
            new ReportColumn('gross_profit', 'Laba Kotor', 'money', 16),
        ];
    }

    protected function summary(array $rows): array
    {
        return [
            ['label' => 'Total denda', 'value' => $this->sum($rows, 'penalty_total'), 'type' => 'money'],
            ['label' => 'Total biaya perawatan', 'value' => $this->sum($rows, 'maintenance_cost'), 'type' => 'money'],
            ['label' => 'Total pendapatan', 'value' => $this->sum($rows, 'revenue_total'), 'type' => 'money'],
            ['label' => 'Laba kotor', 'value' => $this->sum($rows, 'gross_profit'), 'type' => 'money'],
        ];
    }
}
