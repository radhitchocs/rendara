<?php

namespace App\Filament\Reports;

class StockDemandReport extends Report
{
    public function key(): string
    {
        return 'permintaan-stok';
    }

    public function title(): string
    {
        return 'Permintaan vs Stok Alat';
    }

    public function description(): string
    {
        return 'Permintaan, puncak pemakaian bersamaan, dan hari stok habis per alat berjumlah — bahan rekomendasi pengadaan.';
    }

    protected function functionName(): string
    {
        return 'fn_report_stock_demand';
    }

    public function columns(): array
    {
        return [
            new ReportColumn('stock_code', 'Kode', 'text', 12),
            new ReportColumn('stock_name', 'Alat', 'text', 22),
            new ReportColumn('unit_name', 'Unit', 'text', 20),
            new ReportColumn('stock_quantity', 'Stok', 'int', 8),
            new ReportColumn('requests', 'Permintaan', 'int', 11),
            new ReportColumn('requested_quantity', 'Jumlah diminta', 'int', 13),
            new ReportColumn('unfulfilled', 'Tak terpenuhi', 'int', 12),
            new ReportColumn('peak_in_use', 'Puncak dipakai', 'int', 13),
            new ReportColumn('days_at_capacity', 'Hari penuh', 'int', 10),
            new ReportColumn('recommendation', 'Rekomendasi', 'text', 26),
        ];
    }

    protected function summary(array $rows): array
    {
        $rows = collect($rows);

        return [
            ['label' => 'Jenis alat', 'value' => $rows->count(), 'type' => 'int'],
            ['label' => 'Perlu ditambah', 'value' => $rows->filter(fn ($r) => str_starts_with($r['recommendation'], 'Tambah'))->count(), 'type' => 'int'],
            ['label' => 'Total permintaan', 'value' => $rows->sum('requests'), 'type' => 'int'],
        ];
    }
}
