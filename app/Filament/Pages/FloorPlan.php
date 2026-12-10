<?php

namespace App\Filament\Pages;

use App\Http\Controllers\HomeController;
use App\Models\Building;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Vite;

/** Denah Gedung untuk pengelola: status ruang per jam, jadwal per ruang, dan pencarian ruang kosong. */
class FloorPlan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'Peminjaman';

    protected static ?string $navigationLabel = 'Denah gedung';

    protected static ?string $title = 'Denah gedung';

    protected static ?string $slug = 'denah';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.floor-plan';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $buildings = Building::orderBy('code')->get();
        $building = $buildings->firstWhere('code', request()->query('gedung', config('sipinjam.default_building'))) ?? $buildings->first();

        return [
            'config' => $building ? HomeController::denahConfig($building, bookUrl: '') : null,
            'scriptUrl' => Vite::asset('resources/js/denah/denah.js'),
        ];
    }
}
