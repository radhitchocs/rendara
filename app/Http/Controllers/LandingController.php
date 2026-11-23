<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $categories = VehicleCategory::withCount('vehicles')
            ->orderBy('name')
            ->get();

        $featuredVehicles = Vehicle::with(['category', 'partner'])
            ->where('status', VehicleStatus::Available)
            ->take(6)
            ->get();

        $featuredPartners = Partner::where('is_active', true)
            ->withCount(['vehicles' => fn ($q) => $q->where('status', '!=', VehicleStatus::Maintenance)])
            ->take(6)
            ->get();

        return view('landing.index', [
            'categories' => $categories,
            'featuredVehicles' => $featuredVehicles,
            'featuredPartners' => $featuredPartners,
        ]);
    }
}
