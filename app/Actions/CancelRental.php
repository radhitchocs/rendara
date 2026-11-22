<?php

namespace App\Actions;

use App\Enums\RentalStatus;
use App\Exceptions\InvalidRentalStatusTransitionException;
use App\Models\Rental;
use Illuminate\Support\Facades\DB;

class CancelRental
{
    /**
     * Cancel a rental prior to vehicle release (active state).
     */
    public function execute(Rental $rental, ?string $reason = null): Rental
    {
        if (! $rental->status->canTransitionTo(RentalStatus::Cancelled)) {
            throw new InvalidRentalStatusTransitionException(
                "Rental dengan status '{$rental->status->label()}' tidak dapat dibatalkan."
            );
        }

        return DB::transaction(function () use ($rental, $reason) {
            $updatedNotes = $rental->notes;
            if ($reason) {
                $cancelNote = 'Pembatalan: '.$reason;
                $updatedNotes = $rental->notes ? ($rental->notes."\n".$cancelNote) : $cancelNote;
            }

            $rental->update([
                'status' => RentalStatus::Cancelled,
                'notes' => $updatedNotes,
            ]);

            return $rental->fresh();
        });
    }
}
