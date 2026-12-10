<?php

namespace App\Filament\Widgets;

use App\Http\Controllers\HomeController;
use App\Models\Building;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Vite;

/** Mini denah di dashboard (komponen yang sama dengan situs publik). */
class FloorPlanWidget extends Widget
{
    protected static string $view = 'filament.widgets.floor-plan';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $building = Building::where('code', config('sipinjam.default_building'))->first();

        return [
            'config' => $building ? HomeController::denahConfig($building, bookUrl: '') : null,
            'scriptUrl' => Vite::asset('resources/js/denah/denah.js'),
        ];
    }
}
