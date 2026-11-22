<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidOperationException;
use App\Exceptions\InvalidRentalStatusTransitionException;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RejectPayment
{
    /**
     * Admin or staff rejects a payment proof with notes, reverting rental to pending_payment.
     */
    public function execute(Payment $payment, User $verifier, string $rejectionNote): Payment
    {
        if ($payment->status !== PaymentStatus::Pending) {
            throw new InvalidOperationException(
                'Hanya pembayaran berstatus pending yang dapat ditolak.'
            );
        }

        $rejectionNote = trim($rejectionNote);
        if (empty($rejectionNote)) {
            throw new InvalidOperationException('Catatan alasan penolakan wajib diisi.');
        }

        $rental = $payment->rental;

        // Validating transition: awaiting_verification -> pending_payment
        if (! $rental->status->canTransitionTo(RentalStatus::PendingPayment)) {
            throw new InvalidRentalStatusTransitionException(
                "Rental dengan status '{$rental->status->label()}' tidak dapat dikembalikan ke status belum dibayar."
            );
        }

        return DB::transaction(function () use ($payment, $rental, $verifier, $rejectionNote) {
            $payment->update([
                'status' => PaymentStatus::Rejected,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'rejection_note' => $rejectionNote,
            ]);

            // Revert rental back to pending_payment and extend expiration window
            $rental->update([
                'status' => RentalStatus::PendingPayment,
                'expires_at' => now()->addHours(config('rendara.rental.expire_hours', 24)),
            ]);

            return $payment->fresh();
        });
    }
}
