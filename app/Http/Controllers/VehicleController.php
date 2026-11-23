<?php

namespace App\Http\Controllers;

use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $categories = VehicleCategory::orderBy('name')->get();
        $partners = Partner::where('is_active', true)->orderBy('name')->get();

        $type = $request->query('type', 'all');
        $partnerId = $request->query('partner');
        $categoryId = $request->query('category');
        $transmission = $request->query('transmission');
        $sort = $request->query('sort', 'price_asc');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $typeParam = ($type === 'car' || $type === 'motorcycle') ? $type : null;
        $partnerParam = $partnerId ? (int) $partnerId : null;

        // Check if date filter is active: use fn_available_vehicles from PostgreSQL
        if ($startDate && $endDate && $startDate <= $endDate) {
            $parsedStart = Carbon::parse($startDate)->toDateString();
            $parsedEnd = Carbon::parse($endDate)->toDateString();
            $query = Vehicle::availableForDates($parsedStart, $parsedEnd, $typeParam, $partnerParam);
        } else {
            $query = Vehicle::query()->where('status', '!=', VehicleStatus::Maintenance);

            if ($typeParam === 'car') {
                $query->whereHas('category', fn ($c) => $c->where('type', VehicleType::Car->value));
            } elseif ($typeParam === 'motorcycle') {
                $query->whereHas('category', fn ($c) => $c->where('type', VehicleType::Motorcycle->value));
            }

            if ($partnerParam) {
                $query->where('partner_id', $partnerParam);
            }
        }

        $query->whereHas('partner', fn ($p) => $p->where('is_active', true));

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($transmission && in_array($transmission, [Transmission::Manual->value, Transmission::Automatic->value])) {
            $query->where('transmission', $transmission);
        }

        match ($sort) {
            'price_desc' => $query->orderBy('daily_rate', 'desc'),
            'latest' => $query->orderBy('year', 'desc'),
            default => $query->orderBy('daily_rate', 'asc'),
        };

        $vehicles = $query->with(['category', 'partner'])->paginate(12)->withQueryString();

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'categories' => $categories,
            'partners' => $partners,
            'selectedType' => $type,
            'selectedPartner' => $partnerId,
            'selectedCategory' => $categoryId,
            'selectedTransmission' => $transmission,
            'selectedSort' => $sort,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    public function show(Vehicle $vehicle): View
    {
        $vehicle->load(['category', 'partner']);

        $relatedVehicles = Vehicle::where('category_id', $vehicle->category_id)
            ->where('id', '!=', $vehicle->id)
            ->where('status', VehicleStatus::Available)
            ->with(['category', 'partner'])
            ->take(3)
            ->get();

        return view('vehicles.show', [
            'vehicle' => $vehicle,
            'relatedVehicles' => $relatedVehicles,
        ]);
    }
}
