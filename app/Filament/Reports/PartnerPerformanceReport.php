<?php

namespace App\Filament\Reports;

class PartnerPerformanceReport extends Report
{
    public function key(): string
    {
        return 'kinerja-mitra';
    }

    public function title(): string
    {
        return 'Kinerja Mitra';
    }

    public function description(): string
    {
        return 'Armada, booking, rasio batal, pendapatan, dan utilisasi per mitra dengan baris total (GROUPING SETS).';
    }

    protected function functionName(): string
    {
        return 'fn_report_partner_performance';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('partner_name', 'Mitra', 'text', 28),
            new ReportColumn('fleet_size', 'Armada', 'int', 9),
            new ReportColumn('bookings', 'Booking', 'int', 9),
            new ReportColumn('completed', 'Selesai', 'int', 9),
            new ReportColumn('cancelled', 'Batal', 'int', 8),
            new ReportColumn('cancel_rate_pct', 'Rasio Batal', 'percent', 11),
            new ReportColumn('revenue_total', 'Pendapatan', 'money', 17),
            new ReportColumn('utilization_pct', 'Utilisasi', 'percent', 11),
        ];
    }

    protected function summary(array $rows): array
    {
        $total = collect($rows)->firstWhere('is_total', true) ?? [];
        $leader = collect($rows)->where('is_total', false)->sortByDesc('revenue_total')->first();

        return [
            ['label' => 'Jumlah mitra', 'value' => count($rows) - ($total ? 1 : 0), 'type' => 'int'],
            ['label' => 'Total pendapatan', 'value' => $total['revenue_total'] ?? 0, 'type' => 'money'],
            ['label' => 'Utilisasi keseluruhan', 'value' => $total['utilization_pct'] ?? 0, 'type' => 'percent'],
            ['label' => 'Pendapatan tertinggi', 'value' => $leader && $leader['revenue_total'] > 0 ? $leader['partner_name'] : '-', 'type' => 'text'],
        ];
    }
}
