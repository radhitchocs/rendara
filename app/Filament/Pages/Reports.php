<?php

namespace App\Filament\Pages;

use App\Filament\Reports\Report;
use App\Filament\Reports\Reports as ReportRegistry;
use App\Http\Controllers\ReportController;
use App\Models\Partner;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Vite;

/**
 * Menu Laporan: tab per laporan, filter periode & mitra, pratinjau PDF / Excel, dan unduhan.
 * Data diambil dari {@see ReportController}.
 */
class Reports extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?string $navigationGroup = 'Laporan';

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
                    'end' => $today->toDateString(),
                ],
                'isPartner' => $user->isPartner(),
                'partnerName' => $user->isPartner() ? $user->partner?->name : null,
                'partners' => $user->isPartner()
                    ? []
                    : Partner::orderBy('name')->get(['id', 'name'])->map(fn (Partner $partner): array => ['id' => $partner->id, 'name' => $partner->name])->all(),
                'urls' => [
                    'data' => route('filament.admin.reports.data', ['report' => '__REPORT__']),
                    'excel' => route('filament.admin.reports.excel', ['report' => '__REPORT__']),
                ],
            ],
        ];
    }
}
