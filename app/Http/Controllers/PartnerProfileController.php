<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerProfileController extends Controller
{
    /**
     * Halaman profil detail mitra rental beserta daftar armadanya.
     */
    public function show(Request $request, string $slug): View
    {
        $partner = Partner::where('slug', $slug)
            ->where('is_active', true)
            ->with(['vehicles' => function ($query) {
                $query->where('status', '!=', VehicleStatus::Maintenance)
                    ->with('category')
                    ->orderBy('daily_rate');
            }])
            ->firstOrFail();

        $selectedType = $request->query('type', 'all');

        $vehicles = $partner->vehicles;
        if ($selectedType === 'car') {
            $vehicles = $vehicles->filter(fn ($v) => $v->category?->type === VehicleType::Car || $v->isCar());
        } elseif ($selectedType === 'motorcycle') {
            $vehicles = $vehicles->filter(fn ($v) => $v->category?->type === VehicleType::Motorcycle || $v->isMotorcycle());
        }

        return view('partner.show', [
            'partner' => $partner,
            'vehicles' => $vehicles,
            'selectedType' => $selectedType,
        ]);
    }
}
