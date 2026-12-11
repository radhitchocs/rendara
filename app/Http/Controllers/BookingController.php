<?php

namespace App\Http\Controllers;

use App\Actions\SubmitBooking;
use App\Actions\TransitionBooking;
use App\Casts\TimeRange;
use App\Enums\Role;
use App\Exceptions\BookingRejected;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Asset;
use App\Models\AssetStock;
use App\Models\Booking;
use App\Models\Room;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('bookings.index', [
            'bookings' => $user->bookings()->with(['items.room', 'items.asset', 'items.assetStock', 'unit', 'waitlist'])->latest()->paginate(10),
            'points' => $user->activePenaltyPoints(),
            'user' => $user,
        ]);
    }

    public function show(Request $request, Booking $booking): View
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        return view('bookings.show', [
            'booking' => $booking->load(['items.room', 'items.asset', 'items.assetStock', 'unit', 'approvals.approver', 'handover', 'waitlist', 'penaltyPoints']),
        ]);
    }

    public function create(Request $request): View
    {
        $rooms = Room::with(['floor', 'unit'])->where('is_bookable', true)->orderBy('floor_id')->orderBy('code')->get();
        $now = CarbonImmutable::now('Asia/Jakarta');

        return view('bookings.create', [
            'rooms' => $rooms,
            'assets' => Asset::where('is_bookable', true)->where('status', '!=', 'rusak')->orderBy('name')->get(['id', 'unit_id', 'name', 'category', 'approval_levels']),
            'stocks' => AssetStock::where('quantity', '>', 0)->orderBy('name')->get(['id', 'unit_id', 'name', 'quantity', 'unit_label']),
            'units' => $rooms->pluck('unit')->filter()->unique('id')->mapWithKeys(fn ($unit) => [$unit->id => $unit->name])
                ->union(Unit::whereIn('id', Asset::pluck('unit_id')->merge(AssetStock::pluck('unit_id')))->pluck('name', 'id')),
            'prefill' => [
                'room' => $request->query('ruang'),
                'date' => $request->query('tanggal', $now->toDateString()),
                'start' => $request->query('mulai', '08:00'),
                'end' => $request->query('selesai', '10:00'),
            ],
            'user' => $request->user(),
        ]);
    }

    public function store(StoreBookingRequest $request, SubmitBooking $submit): RedirectResponse
    {
        $data = $request->validated();
        $start = CarbonImmutable::parse("{$data['date']} {$data['start']}", 'Asia/Jakarta');
        $end = CarbonImmutable::parse("{$data['date']} {$data['end']}", 'Asia/Jakarta');
        $waitlist = $request->boolean('waitlist');

        $letterPath = $request->file('letter')?->store('surat-permohonan/'.now()->format('Y/m'), config('filesystems.default'));

        try {
            $booking = $submit->handle($request->user(), [
                'purpose' => $data['purpose'],
                'description' => $data['description'] ?? null,
                'organization' => $data['organization'] ?? ($request->user()->role === Role::Ormawa ? $request->user()->name : null),
                'participants' => (int) $data['participants'],
                'start' => $start,
                'end' => $end,
                'items' => $request->items(),
                'letter_path' => $letterPath,
            ], $waitlist);
        } catch (BookingRejected $exception) {
            if ($letterPath) {
                Storage::disk(config('filesystems.default'))->delete($letterPath);
            }

            return back()->withInput()->withErrors(['booking' => $exception->getMessage()])
                ->with('can_waitlist', in_array($exception->reason, ['bentrok', 'stok'], true) && ! $waitlist);
        }

        return redirect()->route('bookings.show', $booking)->with('success', $waitlist
            ? 'Anda masuk daftar tunggu. Pengajuan akan naik otomatis bila slot kosong.'
            : 'Pengajuan terkirim dan menunggu persetujuan pengelola.');
    }

    public function cancel(Request $request, Booking $booking, TransitionBooking $transition): RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        try {
            $transition->cancel($booking, $request->input('reason') ?: 'Dibatalkan pemohon.');
        } catch (BookingRejected $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Pengajuan dibatalkan. Slot dilepas untuk antrean berikutnya.');
    }

    /**
     * Cek ketersediaan langsung sebelum submit: bentrok, sisa stok, ruang serupa yang kosong,
     * dan jam kosong terdekat untuk ruang yang dipilih (generate_series per 30 menit).
     */
    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'room' => ['nullable', 'string'],
            'assets' => ['nullable', 'array'],
            'stocks' => ['nullable', 'array'],
            'participants' => ['nullable', 'integer'],
        ]);

        $period = TimeRange::literal("{$data['date']} {$data['start']}", "{$data['date']} {$data['end']}");
        $room = ! empty($data['room']) ? Room::where('code', $data['room'])->first() : null;
        $keys = array_values(array_filter([
            $room ? 'room:'.$room->id : null,
            ...array_map(fn ($id) => 'asset:'.(int) $id, $data['assets'] ?? []),
        ]));

        $conflicts = $keys ? DB::select(<<<'SQL'
            SELECT COALESCE(r.name, a.name) AS resource, o.source_type, o.label,
                   to_char(lower(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS starts,
                   to_char(upper(o.period) AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS ends
            FROM occupancies o
            LEFT JOIN rooms r ON r.id = o.room_id
            LEFT JOIN assets a ON a.id = o.asset_id
            WHERE o.resource_key = ANY (CAST(? AS text[])) AND o.period && CAST(? AS tstzrange)
            ORDER BY lower(o.period)
            SQL, ['{'.implode(',', $keys).'}', $period]) : [];

        $stocks = collect(array_filter($data['stocks'] ?? []))->map(function ($quantity, $id) use ($period) {
            $remaining = (int) DB::selectOne('SELECT fn_stock_remaining(?, CAST(? AS tstzrange)) AS remaining', [(int) $id, $period])->remaining;

            return ['id' => (int) $id, 'requested' => (int) $quantity, 'remaining' => $remaining, 'ok' => $remaining >= (int) $quantity];
        })->values();

        $alternatives = ['rooms' => [], 'times' => []];
        if ($room && $conflicts) {
            $alternatives['rooms'] = DB::select(<<<'SQL'
                SELECT r.code, r.name, r.capacity
                FROM rooms r
                WHERE r.is_bookable AND r.id <> ? AND r.room_type = ? AND r.capacity >= ?
                  AND NOT EXISTS (SELECT 1 FROM occupancies o WHERE o.room_id = r.id AND o.period && CAST(? AS tstzrange))
                ORDER BY abs(r.capacity - ?), r.code
                LIMIT 4
                SQL, [$room->id, $room->room_type->value, max(1, (int) ($data['participants'] ?? 1)), $period, $room->capacity]);

            $alternatives['times'] = DB::select(<<<'SQL'
                WITH requested AS (
                    SELECT CAST(? AS tstzrange) AS period
                ), slots AS (
                    SELECT s AS starts, s + (upper(q.period) - lower(q.period)) AS ends
                    FROM requested q,
                         generate_series(
                             (CAST(? AS date) + time '07:00') AT TIME ZONE 'Asia/Jakarta',
                             (CAST(? AS date) + time '21:00') AT TIME ZONE 'Asia/Jakarta' - (upper(q.period) - lower(q.period)),
                             interval '30 minutes') AS s
                )
                SELECT to_char(starts AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS starts,
                       to_char(ends AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS ends
                FROM slots, requested q
                WHERE NOT EXISTS (SELECT 1 FROM occupancies o WHERE o.room_id = ? AND o.period && tstzrange(slots.starts, slots.ends, '[)'))
                  AND starts > now()
                ORDER BY abs(EXTRACT(EPOCH FROM starts - lower(q.period)))
                LIMIT 3
                SQL, [$period, $data['date'], $data['date'], $room->id]);
        }

        return response()->json([
            'ok' => ! $conflicts && $stocks->every(fn ($stock) => $stock['ok']),
            'conflicts' => $conflicts,
            'stocks' => $stocks,
            'alternatives' => $alternatives,
            'capacity' => $room?->capacity,
        ]);
    }
}
