<?php

namespace App\Filament\Reports;

/**
 * Daftar laporan di menu Laporan, sesuai urutan tab.
 */
final class Reports
{
    /**
     * @return array<string, Report>
     */
    public static function all(): array
    {
        $reports = [
            new RevenueReport,
            new RentalsReport,
            new ReceivablesReport,
            new FleetUtilizationReport,
            new PenaltiesMaintenanceReport,
            new PartnerPerformanceReport,
        ];

        return collect($reports)->keyBy(fn (Report $report): string => $report->key())->all();
    }

    public static function find(string $key): ?Report
    {
        return self::all()[$key] ?? null;
    }
}
