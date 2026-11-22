<?php

namespace App\Http\Controllers;

use App\Enums\Transmission;
use App\Enums\VehicleStatus;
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

        $categoryId = $request->query('category');
        $transmission = $request->query('transmission');
        $sort = $request->query('sort', 'price_asc');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        // Check if date filter is active: use fn_available_vehicles from PostgreSQL
        if ($startDate && $endDate && $startDate <= $endDate) {
            $parsedStart = Carbon::parse($startDate)->toDateString();
            $parsedEnd = Carbon::parse($endDate)->toDateString();
            $query = Vehicle::availableForDates($parsedStart, $parsedEnd);
        } else {
            $query = Vehicle::query()->where('status', '!=', VehicleStatus::Maintenance);
        }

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

        $vehicles = $query->with('category')->paginate(12)->withQueryString();

        return view('vehicles.index', [
            'vehicles' => $vehicles,
            'categories' => $categories,
            'selectedCategory' => $categoryId,
            'selectedTransmission' => $transmission,
            'selectedSort' => $sort,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);
    }

    public function show(Vehicle $vehicle): View
    {
        $vehicle->load('category');

        $relatedVehicles = Vehicle::where('category_id', $vehicle->category_id)
            ->where('id', '!=', $vehicle->id)
            ->where('status', VehicleStatus::Available)
            ->take(3)
            ->get();

        return view('vehicles.show', [
            'vehicle' => $vehicle,
            'relatedVehicles' => $relatedVehicles,
        ]);
    }
}
