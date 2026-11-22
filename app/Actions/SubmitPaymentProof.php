<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Exceptions\InvalidOperationException;
use App\Exceptions\InvalidRentalStatusTransitionException;
use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SubmitPaymentProof
{
    /**
     * Submit manual bank transfer payment proof for a rental.
     *
     * @param array{
     *     sender_name: string,
     *     amount: float|int|string,
     *     proof_file: UploadedFile|string,
     *     type?: PaymentType|string,
     * } $data
     */
    public function execute(Rental $rental, array $data): Payment
    {
        // 1. Validate status transition
        if (! $rental->status->canTransitionTo(RentalStatus::AwaitingVerification)) {
            throw new InvalidRentalStatusTransitionException(
                "Tidak dapat mengunggah bukti pembayaran untuk rental dengan status '{$rental->status->label()}'."
            );
        }

        // Amount must be positive
        $amount = (float) $data['amount'];
        if ($amount <= 0) {
            throw new InvalidOperationException('Nominal pembayaran harus lebih besar dari 0.');
        }

        return DB::transaction(function () use ($rental, $data, $amount) {
            $proofPath = null;

            if (isset($data['proof_file'])) {
                if ($data['proof_file'] instanceof UploadedFile) {
                    $disk = config('filesystems.default', 'public');
                    $proofPath = $data['proof_file']->store('payment-proofs', $disk);
                } elseif (is_string($data['proof_file'])) {
                    $proofPath = $data['proof_file'];
                }
            }

            $type = $data['type'] ?? PaymentType::Full;
            if (is_string($type)) {
                $type = PaymentType::from($type);
            }

            // Create Payment record
            $payment = Payment::create([
                'rental_id' => $rental->id,
                'type' => $type,
                'amount' => $amount,
                'method' => 'transfer',
                'sender_name' => $data['sender_name'],
                'proof_path' => $proofPath,
                'status' => PaymentStatus::Pending,
            ]);

            // Transition rental status to awaiting_verification
            $rental->update([
                'status' => RentalStatus::AwaitingVerification,
            ]);

            return $payment;
        });
    }
}
