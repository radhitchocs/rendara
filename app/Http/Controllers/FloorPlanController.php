<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Data denah interaktif: status ruang per lantai pada waktu tertentu, jadwal satu ruang dalam
 * sehari, dan pencarian ruang kosong pada rentang jam. Semua dari tabel occupancies.
 */
class FloorPlanController extends Controller
{
    public function status(Request $request, Floor $floor): JsonResponse
    {
        $at = $this->moment($request->query('at'));
        $local = $at->setTimezone('Asia/Jakarta');
        $minutes = $local->hour * 60 + $local->minute;

        return response()->json([
            'at' => $local->toIso8601String(),
            'is_open' => $minutes >= 7 * 60 && $minutes < 21 * 60,
            'rooms' => $floor->roomStatusesAt($at),
        ]);
    }

    public function timeline(Request $request, Room $room): JsonResponse
    {
        $date = $request->date('date', 'Y-m-d', 'Asia/Jakarta') ?? CarbonImmutable::now('Asia/Jakarta');

        $items = DB::select(<<<'SQL'
            SELECT o.source_type, o.state, o.label,
                   to_char(lower(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS starts,
                   to_char(upper(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS ends
            FROM occupancies o
            WHERE o.resource_key = :key
              AND o.period && fn_wib_range(CAST(:date AS date), '00:00', '23:59')
            ORDER BY lower(o.period)
            SQL, ['key' => $room->resourceKey(), 'date' => $date->toDateString()]);

        return response()->json(['date' => $date->toDateString(), 'items' => $items]);
    }

    /**
     * Jadwal sehari semua ruang satu gedung dalam satu permintaan (denah menghitung status,
     * kepadatan, dan jadwal ruang dari sini tanpa bertanya ulang ke server saat jam digeser).
     */
    public function day(Request $request, Building $building): JsonResponse
    {
        $date = $request->date('date', 'Y-m-d', 'Asia/Jakarta') ?? CarbonImmutable::now('Asia/Jakarta');

        $items = DB::select(<<<'SQL'
            SELECT r.code AS room, o.source_type, o.state, o.label,
                   to_char(lower(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS starts,
                   to_char(upper(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS ends
            FROM occupancies o
            JOIN rooms r ON r.id = o.room_id
            JOIN floors f ON f.id = r.floor_id
            WHERE f.building_id = :building
              AND o.period && fn_wib_range(CAST(:date AS date), '00:00', '23:59')
            ORDER BY r.code, lower(o.period)
            SQL, ['building' => $building->id, 'date' => $date->toDateString()]);

        $rooms = [];
        foreach ($items as $item) {
            $rooms[$item->room][] = [
                'source_type' => $item->source_type,
                'state' => $item->state,
                'label' => $item->label,
                'starts' => $item->starts,
                'ends' => $item->ends,
            ];
        }

        return response()->json(['date' => $date->toDateString(), 'rooms' => (object) $rooms]);
    }

    public function available(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'from' => ['required', 'date_format:H:i'],
            'to' => ['required', 'date_format:H:i', 'after:from'],
            'building' => ['nullable', 'string'],
        ]);

        $codes = DB::table('rooms')
            ->join('floors', 'floors.id', '=', 'rooms.floor_id')
            ->join('buildings', 'buildings.id', '=', 'floors.building_id')
            ->where('rooms.is_bookable', true)
            ->when($data['building'] ?? null, fn ($query, $code) => $query->where('buildings.code', $code))
            ->whereNotExists(fn ($query) => $query->select(DB::raw(1))
                ->from('occupancies')
                ->whereColumn('occupancies.room_id', 'rooms.id')
                ->whereRaw('occupancies.period && fn_wib_range(CAST(? AS date), CAST(? AS time), CAST(? AS time))', [$data['date'], $data['from'], $data['to']]))
            ->orderBy('rooms.code')
            ->pluck('rooms.code');

        return response()->json(['codes' => $codes]);
    }

    private function moment(?string $value): CarbonImmutable
    {
        try {
            return $value ? CarbonImmutable::parse($value) : CarbonImmutable::now();
        } catch (\Throwable) {
            return CarbonImmutable::now();
        }
    }
}
