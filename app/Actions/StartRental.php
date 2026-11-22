<?php

namespace App\Actions;

use App\Enums\RentalStatus;
use App\Exceptions\InvalidOperationException;
use App\Exceptions\InvalidRentalStatusTransitionException;
use App\Models\Rental;
use Illuminate\Support\Facades\DB;

class StartRental
{
    /**
     * Start rental (check-out): records starting odometer and activates rental.
     */
    public function execute(Rental $rental, int $odometerStart, ?string $notes = null): Rental
    {
        if (! $rental->status->canTransitionTo(RentalStatus::Active)) {
            throw new InvalidRentalStatusTransitionException(
                "Tidak dapat memulai rental dengan status '{$rental->status->label()}'."
            );
        }

        if ($odometerStart < 0) {
            throw new InvalidOperationException('Odometer awal tidak boleh bernilai negatif.');
        }

        return DB::transaction(function () use ($rental, $odometerStart, $notes) {
            $updatedNotes = $rental->notes;
            if ($notes) {
                $updatedNotes = $rental->notes ? ($rental->notes."\n".$notes) : $notes;
            }

            $rental->update([
                'status' => RentalStatus::Active,
                'odometer_start' => $odometerStart,
                'notes' => $updatedNotes,
            ]);

            // Database trigger trg_rentals_sync_vehicle_status automatically sets vehicle to 'rented'
            return $rental->fresh();
        });
    }
}
