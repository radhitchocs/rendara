<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetStock;
use App\Models\Building;
use App\Models\Room;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index(): View
    {
        $building = Building::where('code', config('sipinjam.default_building'))->firstOrFail();

        return view('home', [
            'building' => $building,
            'denah' => self::denahConfig($building),
            'stats' => [
                'rooms' => Room::where('is_bookable', true)->count(),
                'assets' => Asset::where('is_bookable', true)->count() + (int) AssetStock::sum('quantity'),
                'today' => DB::table('occupancies')
                    ->where('source_type', 'peminjaman')
                    ->whereRaw("period && fn_wib_range((now() AT TIME ZONE 'Asia/Jakarta')::date, '00:00', '23:59')")
                    ->distinct('booking_id')->count('booking_id'),
                'courses' => DB::table('course_schedules')
                    ->join('semesters', 'semesters.id', '=', 'course_schedules.semester_id')
                    ->where('semesters.is_active', true)->count(),
            ],
        ]);
    }

    /**
     * Konfigurasi komponen denah + URL API (dipakai juga oleh halaman Filament "Denah Gedung").
     *
     * @return array<string, mixed>
     */
    public static function denahConfig(Building $building, ?string $bookUrl = null): array
    {
        return [
            ...$building->denahConfig(),
            'urls' => [
                'status' => route('api.floors.status', ['floor' => '__FLOOR__']),
                'timeline' => route('api.rooms.timeline', ['room' => '__ROOM__']),
                'available' => route('api.rooms.available', ['building' => $building->code]),
                'day' => route('api.buildings.day', ['building' => $building->code]),
                'book' => $bookUrl ?? (\Route::has('bookings.create') ? route('bookings.create') : null),
            ],
        ];
    }
}
