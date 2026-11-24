<?php

namespace App\Http\Controllers;

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Partner;
use App\Models\VehicleCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MapController extends Controller
{
    /**
     * Tampilan utama peta interaktif mitra rental.
     */
    public function index(): View
    {
        return view('map.index', [
            'mapCategories' => self::chipCategories(),
        ]);
    }

    /**
     * Kategori kendaraan yang dimiliki mitra aktif, untuk chip filter peta.
     *
     * @return list<array{slug: string, label: string, type: string}>
     */
    public static function chipCategories(): array
    {
        return VehicleCategory::query()
            ->whereHas('vehicles', fn ($v) => $v->where('status', '!=', VehicleStatus::Maintenance)
                ->whereHas('partner', fn ($p) => $p->where('is_active', true)))
            ->orderBy('type')
            ->orderBy('name')
            ->get()
            ->map(fn (VehicleCategory $category) => [
                'slug' => $category->slug,
                'label' => $category->chipLabel(),
                'type' => $category->type->value,
            ])
            ->values()
            ->all();
    }

    /**
     * Endpoint JSON data mitra untuk peta interaktif.
     * Menggunakan fn_partners_nearby dan fn_partners_with_availability.
     */
    public function data(Request $request): JsonResponse
    {
        $type = $request->query('type', 'all'); // 'all', 'car', 'motorcycle'
        $q = trim((string) $request->query('q', ''));
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $near = $request->query('near');
        $radius = (float) $request->query('radius', 25.0);

        $query = Partner::where('is_active', true);

        // Filter kata kunci pencarian (Nama, alamat, deskripsi)
        if (! empty($q)) {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'ILIKE', "%{$q}%")
                    ->orWhere('address', 'ILIKE', "%{$q}%")
                    ->orWhere('description', 'ILIKE', "%{$q}%");
            });
        }

        // Filter tipe kendaraan
        if ($type === 'car') {
            $query->whereHas('vehicles', function ($v) {
                $v->where('status', '!=', VehicleStatus::Maintenance)
                    ->whereHas('category', fn ($c) => $c->where('type', VehicleType::Car->value));
            });
        } elseif ($type === 'motorcycle') {
            $query->whereHas('vehicles', function ($v) {
                $v->where('status', '!=', VehicleStatus::Maintenance)
                    ->whereHas('category', fn ($c) => $c->where('type', VehicleType::Motorcycle->value));
            });
        }

        // Filter ketersediaan tanggal memakai PostgreSQL stored function fn_partners_with_availability
        if ($startDate && $endDate) {
            $typeParam = ($type === 'car' || $type === 'motorcycle') ? $type : null;
            $availRows = DB::select(
                'SELECT fn_partners_with_availability(?::date, ?::date, ?) AS partner_id',
                [$startDate, $endDate, $typeParam]
            );
            $availableIds = collect($availRows)->pluck('partner_id')->all();
            $query->whereIn('id', $availableIds);
        }

        // Filter koordinat terdekat memakai PostgreSQL stored function fn_partners_nearby
        $distances = collect();
        if ($near) {
            $coords = explode(',', $near);
            if (count($coords) === 2) {
                $lat = (float) trim($coords[0]);
                $lng = (float) trim($coords[1]);

                $nearbyRows = DB::select(
                    'SELECT partner_id, distance_km FROM fn_partners_nearby(?, ?, ?)',
                    [$lat, $lng, $radius]
                );

                $distances = collect($nearbyRows)->pluck('distance_km', 'partner_id');
                $query->whereIn('id', $distances->keys());
            }
        }

        $partners = $query->with(['vehicles.category'])->get();

        $data = $partners->map(function (Partner $partner) use ($distances) {
            $activeVehicles = $partner->vehicles->where('status', '!=', VehicleStatus::Maintenance);

            $cars = $activeVehicles->filter(function ($v) {
                return $v->category?->type === VehicleType::Car || $v->isCar();
            });

            $motorcycles = $activeVehicles->filter(function ($v) {
                return $v->category?->type === VehicleType::Motorcycle || $v->isMotorcycle();
            });

            $carsCount = $cars->count();
            $motorcyclesCount = $motorcycles->count();

            $pinType = 'both';
            if ($carsCount > 0 && $motorcyclesCount === 0) {
                $pinType = 'car';
            } elseif ($motorcyclesCount > 0 && $carsCount === 0) {
                $pinType = 'motorcycle';
            }

            $minRate = $activeVehicles->min('daily_rate');

            $categories = $activeVehicles
                ->pluck('category')
                ->filter()
                ->unique('id')
                ->map(fn (VehicleCategory $category) => [
                    'slug' => $category->slug,
                    'label' => $category->chipLabel(),
                ])
                ->values()
                ->all();

            $fleetNames = $activeVehicles
                ->sortBy('daily_rate')
                ->map(fn ($v) => trim("{$v->brand} {$v->model}"))
                ->unique()
                ->take(3)
                ->values()
                ->all();

            $distanceKm = $distances->has($partner->id)
                ? round((float) $distances->get($partner->id), 2)
                : null;

            return [
                'id' => $partner->id,
                'name' => $partner->name,
                'slug' => $partner->slug,
                'description' => $partner->description,
                'address' => $partner->address,
                'latitude' => (float) $partner->latitude,
                'longitude' => (float) $partner->longitude,
                'phone' => $partner->phone,
                'whatsapp' => $partner->whatsapp,
                'instagram' => $partner->instagram,
                'opening_hours' => $partner->normalizedOpeningHours(),
                'is_open_now' => $partner->isOpenNow(),
                'today_hours' => $partner->getTodayHoursString(),
                'cars_count' => $carsCount,
                'motorcycles_count' => $motorcyclesCount,
                'min_daily_rate' => $minRate ? (float) $minRate : null,
                'cover_url' => $partner->cover_path
                    ? Storage::disk('public')->url($partner->cover_path)
                    : asset('images/partner-placeholder.svg'),
                'logo_url' => $partner->logo_path
                    ? Storage::disk('public')->url($partner->logo_path)
                    : asset('images/partner-placeholder.svg'),
                'pin_type' => $pinType,
                'categories' => $categories,
                'fleet_names' => $fleetNames,
                'distance_km' => $distanceKm,
            ];
        });

        // Urutkan berdasarkan jarak terdekat jika near query disertakan
        if ($distances->isNotEmpty()) {
            $data = $data->sortBy('distance_km')->values();
        } else {
            $data = $data->sortBy('name')->values();
        }

        return response()->json($data);
    }
}
