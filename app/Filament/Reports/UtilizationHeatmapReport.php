<?php

namespace App\Filament\Reports;

class UtilizationHeatmapReport extends Report
{
    public function key(): string
    {
        return 'heatmap-utilisasi';
    }

    public function title(): string
    {
        return 'Heatmap Utilisasi';
    }

    public function description(): string
    {
        return 'Rata-rata persentase ruang terpakai per jam × hari (kuliah + peminjaman) — bahan penjadwalan.';
    }

    protected function functionName(): string
    {
        return 'fn_report_utilization_heatmap';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('slot_label', 'Jam', 'text', 14),
            new ReportColumn('senin', 'Senin', 'percent', 9),
            new ReportColumn('selasa', 'Selasa', 'percent', 9),
            new ReportColumn('rabu', 'Rabu', 'percent', 9),
            new ReportColumn('kamis', 'Kamis', 'percent', 9),
            new ReportColumn('jumat', 'Jumat', 'percent', 9),
            new ReportColumn('sabtu', 'Sabtu', 'percent', 9),
            new ReportColumn('minggu', 'Minggu', 'percent', 9),
        ];
    }

    protected function summary(array $rows): array
    {
        $peak = ['value' => 0, 'label' => '-'];
        foreach ($rows as $row) {
            foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $day) {
                if (($row[$day] ?? 0) > $peak['value']) {
                    $peak = ['value' => $row[$day], 'label' => ucfirst($day).' '.$row['slot_label']];
                }
            }
        }

        return [
            ['label' => 'Slot tersibuk', 'value' => $peak['label'], 'type' => 'text'],
            ['label' => 'Utilisasi slot tersibuk', 'value' => $peak['value'], 'type' => 'percent'],
        ];
    }
}
