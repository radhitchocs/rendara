<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidOperationException;
use App\Exceptions\InvalidRentalStatusTransitionException;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class VerifyPayment
{
    /**
     * Admin or staff verifies a pending payment, confirming the rental.
     */
    public function execute(Payment $payment, User $verifier): Payment
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw new InvalidOperationException(
                "Pembayaran sudah berstatus '{$payment->status->label()}' dan tidak dapat diverifikasi ulang."
            );
        }

        $rental = $payment->rental;

        if (! $rental->status->canTransitionTo(RentalStatus::Confirmed)) {
            throw new InvalidRentalStatusTransitionException(
                "Rental dengan status '{$rental->status->label()}' tidak dapat dikonfirmasi."
            );
        }

        return DB::transaction(function () use ($payment, $rental, $verifier) {
            $payment->update([
                'status' => PaymentStatus::Verified,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_note' => null,
            ]);

            $rental->update([
                'status' => RentalStatus::Confirmed,
            ]);

            return $payment->fresh();
        });
    }
}
