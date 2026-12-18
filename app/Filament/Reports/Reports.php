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
            new RoomUtilizationReport,
            new UtilizationHeatmapReport,
            new StockDemandReport,
            new ApprovalDurationReport,
            new LateDamageReport,
            new MaintenanceCostReport,
            new BookingRecapReport,
            new BookingHistoryReport,
            new CourseScheduleReport,
        ];

        return collect($reports)->keyBy(fn (Report $report): string => $report->key())->all();
    }

    public static function find(string $key): ?Report
    {
        return self::all()[$key] ?? null;
    }
}
