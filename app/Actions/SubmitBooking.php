<?php

namespace App\Actions;

use App\Casts\TimeRange;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRejected;
use App\Models\Asset;
use App\Models\AssetStock;
use App\Models\Booking;
use App\Models\Room;
use App\Models\User;
use App\Models\Waitlist;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Membuat pengajuan: booking draft + item, lalu status "diajukan". Semua aturan (bentrok, stok,
 * kapasitas, blokir sanksi, satu unit per pengajuan) ditegakkan trigger database; di sini hanya
 * dibungkus savepoint dan errornya diterjemahkan. Dengan $waitlist = true pengajuan masuk antrean.
 */
class SubmitBooking
{
    /**
     * @param  array{
     *     purpose: string,
     *     description?: ?string,
     *     organization?: ?string,
     *     participants: int,
     *     start: mixed,
     *     end: mixed,
     *     items: array<int, array{type: string, id: int, quantity?: int}>,
     *     letter_path?: ?string
     * }  $data
     */
    public function handle(User $user, array $data, bool $waitlist = false): Booking
    {
        try {
            return DB::transaction(function () use ($user, $data, $waitlist): Booking {
                $booking = Booking::create([
                    'user_id' => $user->id,
                    'unit_id' => $this->unitOf($data['items'][0] ?? null),
                    'purpose' => $data['purpose'],
                    'description' => $data['description'] ?? null,
                    'organization' => $data['organization'] ?? null,
                    'participants' => $data['participants'],
                    'period' => TimeRange::literal($data['start'], $data['end']),
                    'letter_path' => $data['letter_path'] ?? null,
                ]);

                foreach ($data['items'] as $item) {
                    $booking->items()->create([
                        'item_type' => $item['type'],
                        'room_id' => $item['type'] === 'ruang' ? $item['id'] : null,
                        'asset_id' => $item['type'] === 'aset' ? $item['id'] : null,
                        'asset_stock_id' => $item['type'] === 'stok' ? $item['id'] : null,
                        'quantity' => $item['type'] === 'stok' ? max(1, (int) ($item['quantity'] ?? 1)) : 1,
                    ]);
                }

                if ($waitlist) {
                    Waitlist::create(['booking_id' => $booking->id]);
                } else {
                    $booking->update(['status' => BookingStatus::Diajukan]);
                }

                return $booking->refresh();
            });
        } catch (QueryException $exception) {
            throw BookingRejected::fromQueryException($exception);
        }
    }

    /**
     * @param  array{type: string, id: int}|null  $item
     */
    private function unitOf(?array $item): ?int
    {
        return match ($item['type'] ?? null) {
            'ruang' => Room::whereKey($item['id'])->value('unit_id'),
            'aset' => Asset::whereKey($item['id'])->value('unit_id'),
            'stok' => AssetStock::whereKey($item['id'])->value('unit_id'),
            default => null,
        } ?? throw new BookingRejected('Pilih minimal satu ruang atau alat.', 'kosong');
    }
}
