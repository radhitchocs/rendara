<?php

namespace App\Actions;

use App\Enums\PenaltyType;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidOperationException;
use App\Exceptions\InvalidRentalStatusTransitionException;
use App\Models\Penalty;
use App\Models\Rental;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReturnRental
{
    /**
     * Complete rental return (check-in): records ending odometer and return timestamp.
     * Late penalties are automatically handled by the database trigger trg_rentals_late_penalty.
     * Additional penalties (damage, fuel, other) can be recorded optionally.
     *
     * @param  array<int, array{type: PenaltyType|string, amount: float|int, notes?: ?string}>  $additionalPenalties
     */
    public function execute(
        Rental $rental,
        int $odometerEnd,
        ?Carbon $returnedAt = null,
        array $additionalPenalties = []
    ): Rental {
        if (! $rental->status->canTransitionTo(RentalStatus::Completed)) {
            throw new InvalidRentalStatusTransitionException(
                "Tidak dapat menyelesaikan pengembalian untuk rental dengan status '{$rental->status->label()}'."
            );
        }

        if ($rental->odometer_start !== null && $odometerEnd < $rental->odometer_start) {
            throw new InvalidOperationException(
                "Odometer akhir ({$odometerEnd}) tidak boleh lebih kecil dari odometer awal ({$rental->odometer_start})."
            );
        }

        $returnedTimestamp = $returnedAt ?? now();

        return DB::transaction(function () use ($rental, $odometerEnd, $returnedTimestamp, $additionalPenalties) {
            $rental->update([
                'status' => RentalStatus::Completed,
                'odometer_end' => $odometerEnd,
                'returned_at' => $returnedTimestamp,
            ]);

            // Insert optional additional penalties (damage, fuel, other)
            foreach ($additionalPenalties as $penaltyData) {
                $type = $penaltyData['type'];
                if (is_string($type)) {
                    $type = PenaltyType::from($type);
                }

                Penalty::create([
                    'rental_id' => $rental->id,
                    'type' => $type,
                    'amount' => $penaltyData['amount'],
                    'notes' => $penaltyData['notes'] ?? null,
                ]);
            }

            // Database trigger trg_rentals_sync_vehicle_status sets vehicle back to 'available'
            // Database trigger trg_rentals_late_penalty automatically inserts late penalty if returned_at::date > end_date
            return $rental->fresh();
        });
    }
}
