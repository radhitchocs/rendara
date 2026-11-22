<?php

namespace App\Actions;

use App\Enums\RentalStatus;
use App\Models\Rental;
use Illuminate\Support\Facades\DB;

class ExpirePendingRentals
{
    /**
     * Cancel all pending_payment rentals that have exceeded their expires_at deadline.
     *
     * @return int Number of cancelled expired rentals
     */
    public function execute(): int
    {
        $expiredRentals = Rental::where('status', RentalStatus::PendingPayment)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $count = 0;

        foreach ($expiredRentals as $rental) {
            DB::transaction(function () use ($rental, &$count) {
                $rental->update([
                    'status' => RentalStatus::Cancelled,
                    'notes' => trim(($rental->notes ?? '')."\nKedaluwarsa otomatis: melewati batas waktu pembayaran 24 jam."),
                ]);
                $count++;
            });
        }

        return $count;
    }
}
