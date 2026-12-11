<?php

namespace App\Actions;

use App\Enums\ApprovalDecision;
use App\Enums\BookingStatus;
use App\Exceptions\BookingRejected;
use App\Models\Approval;
use App\Models\Booking;
use App\Models\Handover;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Aksi lanjutan atas pengajuan: batal, putuskan persetujuan, serah-terima, pengembalian.
 * Validasi (wewenang, urutan tingkat, transisi status, keterlambatan, sanksi) ada di trigger.
 */
class TransitionBooking
{
    public function cancel(Booking $booking, ?string $reason = null): Booking
    {
        return $this->guard(function () use ($booking, $reason) {
            $booking->update(['status' => BookingStatus::Dibatalkan, 'cancel_reason' => $reason]);

            return $booking->refresh();
        });
    }

    public function decide(Approval $approval, ApprovalDecision $decision, ?string $note = null): Approval
    {
        return $this->guard(function () use ($approval, $decision, $note) {
            $approval->update(['decision' => $decision, 'note' => $note]);

            return $approval->refresh();
        });
    }

    /**
     * Ambil satu persetujuan berikutnya yang menunggu tanpa saling tunggu antar-approver:
     * baris yang sedang diproses orang lain dilewati (FOR UPDATE SKIP LOCKED).
     */
    public function claimNextApproval(int $level): ?Approval
    {
        return Approval::query()
            ->where('decision', ApprovalDecision::Menunggu)
            ->where('level', $level)
            ->whereHas('booking', fn ($query) => $query->whereIn('status', [BookingStatus::Diajukan, BookingStatus::Disetujui1]))
            ->orderBy('created_at')
            ->lock('FOR UPDATE SKIP LOCKED')
            ->first();
    }

    /**
     * @param  array<string, bool>  $condition
     */
    public function checkOut(Booking $booking, array $condition = [], ?string $notes = null, ?string $photoPath = null): Handover
    {
        return $this->guard(fn () => Handover::create([
            'booking_id' => $booking->id,
            'checked_out_at' => now(),
            'condition_out' => $condition,
            'notes_out' => $notes,
            'photo_out_path' => $photoPath,
        ]));
    }

    /**
     * @param  array<string, bool>  $condition
     */
    public function checkIn(Handover $handover, array $condition = [], bool $damaged = false, ?string $damageNote = null, ?string $notes = null, ?string $photoPath = null, mixed $at = null): Handover
    {
        return $this->guard(function () use ($handover, $condition, $damaged, $damageNote, $notes, $photoPath, $at) {
            $handover->update([
                'checked_in_at' => $at ?? now(),
                'condition_in' => $condition,
                'is_damaged' => $damaged,
                'damage_note' => $damageNote,
                'notes_in' => $notes,
                'photo_in_path' => $photoPath,
            ]);

            return $handover->refresh();
        });
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function guard(callable $callback): mixed
    {
        try {
            return DB::transaction($callback);
        } catch (QueryException $exception) {
            throw BookingRejected::fromQueryException($exception);
        }
    }
}
