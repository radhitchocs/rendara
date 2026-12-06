<?php

namespace App\Filament\Reports;

class RevenueReport extends Report
{
    public function key(): string
    {
        return 'pendapatan';
    }

    public function title(): string
    {
        return 'Pendapatan';
    }

    public function description(): string
    {
        return 'Pembayaran terverifikasi per hari dan per mitra, dipisah DP, pelunasan, dan denda.';
    }

    protected function functionName(): string
    {
        return 'fn_report_revenue';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('paid_on', 'Tanggal', 'date', 13),
            new ReportColumn('partner_name', 'Mitra', 'text', 26),
            new ReportColumn('transactions', 'Transaksi', 'int', 11),
            new ReportColumn('dp_amount', 'DP', 'money', 15),
            new ReportColumn('full_amount', 'Pelunasan', 'money', 15),
            new ReportColumn('penalty_amount', 'Denda', 'money', 14),
            new ReportColumn('revenue_total', 'Total', 'money', 16),
            new ReportColumn('running_total', 'Kumulatif', 'money', 17),
        ];
    }

    protected function summary(array $rows): array
    {
        $days = count(array_unique(array_column($rows, 'paid_on')));
        $total = $this->sum($rows, 'revenue_total');

        return [
            ['label' => 'Total pendapatan', 'value' => $total, 'type' => 'money'],
            ['label' => 'Jumlah transaksi', 'value' => (int) array_sum(array_column($rows, 'transactions')), 'type' => 'int'],
            ['label' => 'Rata-rata per hari berpendapatan', 'value' => $days ? round($total / $days, 2) : 0, 'type' => 'money'],
            ['label' => 'Pendapatan dari denda', 'value' => $this->sum($rows, 'penalty_amount'), 'type' => 'money'],
        ];
    }
}
