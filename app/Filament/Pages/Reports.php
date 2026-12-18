<?php

namespace App\Filament\Pages;

use App\Filament\Reports\Report;
use App\Filament\Reports\Reports as ReportRegistry;
use App\Http\Controllers\ReportController;
use App\Models\Unit;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;

/**
 * Menu Laporan: tab per laporan, filter periode & mitra, pratinjau PDF / Excel, dan unduhan.
 * Data diambil dari {@see ReportController}.
 */
class Reports extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan';

    protected static ?string $slug = 'laporan';

    protected static string $view = 'filament.pages.reports';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $today = now('Asia/Jakarta');

        return [
            'scriptUrl' => Vite::asset('resources/js/admin/reports.js'),
            'config' => [
                'reports' => array_values(array_map(fn (Report $report): array => [
                    'key' => $report->key(),
                    'title' => $report->title(),
                    'description' => $report->description(),
                ], ReportRegistry::all())),
                'defaults' => [
                    'start' => $today->copy()->startOfMonth()->toDateString(),
                    // Sampai akhir bulan agar peminjaman yang sudah disetujui untuk tanggal mendatang ikut terhitung.
                    'end' => $today->copy()->endOfMonth()->toDateString(),
                ],
                'isUnitLocked' => $user->role->isUnitManager(),
                'unitName' => $user->unit?->name,
                'units' => $user->role->isUnitManager()
                    ? []
                    : Unit::whereIn('type', ['tata_usaha', 'lab', 'prodi'])->orderBy('name')->get(['id', 'name'])->map(fn (Unit $unit): array => ['id' => $unit->id, 'name' => $unit->name])->all(),
                'urls' => [
                    'data' => route('filament.admin.reports.data', ['report' => '__REPORT__']),
                    'excel' => route('filament.admin.reports.excel', ['report' => '__REPORT__']),
                ],
            ],
        ];
    }

    /** Perbarui materialized view laporan (REFRESH ... CONCURRENTLY lewat function SECURITY DEFINER). */
    public function refreshViews(): void
    {
        DB::select('SELECT fn_refresh_report_views()');
        Notification::make()->success()->title('Data laporan diperbarui.')->send();
    }
}
