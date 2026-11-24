<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;

class LandingController extends Controller
{
    public function index(): View
    {
        $featuredPartners = Partner::where('is_active', true)
            ->with(['vehicles' => fn ($q) => $q->where('status', '!=', VehicleStatus::Maintenance)->with('category')])
            ->orderBy('name')
            ->take(8)
            ->get()
            ->map(fn (Partner $partner) => $this->summarize($partner))
            ->all();

        return view('landing.index', [
            'featuredPartners' => $featuredPartners,
            'mapCategories' => MapController::chipCategories(),
        ]);
    }

    /**
     * Ringkasan mitra untuk baris pil "Ada apa aja sih di sekitarku ?".
     *
     * @return array{name: string, slug: string, cover_url: string, pin_type: string, summary: string, min_daily_rate: ?float}
     */
    private function summarize(Partner $partner): array
    {
        $vehicles = $partner->vehicles;
        $hasCars = $vehicles->contains(fn (Vehicle $v) => $v->isCar());
        $hasMotorcycles = $vehicles->contains(fn (Vehicle $v) => $v->isMotorcycle());

        $pinType = match (true) {
            $hasCars && ! $hasMotorcycles => 'car',
            $hasMotorcycles && ! $hasCars => 'motorcycle',
            default => 'both',
        };

        $fleet = $vehicles->sortBy('daily_rate')
            ->map(fn (Vehicle $v) => trim("{$v->brand} {$v->model}"))
            ->unique()
            ->take(3)
            ->implode(', ');

        $minRate = $vehicles->min('daily_rate');

        return [
            'name' => $partner->name,
            'slug' => $partner->slug,
            'cover_url' => $partner->cover_path
                ? Storage::disk('public')->url($partner->cover_path)
                : asset('images/partner-placeholder.svg'),
            'pin_type' => $pinType,
            'summary' => $fleet !== '' ? $fleet : (string) $partner->address,
            'min_daily_rate' => $minRate ? (float) $minRate : null,
        ];
    }
}
