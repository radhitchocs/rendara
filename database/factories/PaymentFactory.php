<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rental_id' => Rental::factory(),
            'type' => PaymentType::Full,
            'amount' => 500000,
            'method' => 'transfer',
            'sender_name' => fake()->name(),
            'proof_path' => null,
            'status' => PaymentStatus::Pending,
            'verified_by' => null,
            'verified_at' => null,
            'rejection_note' => null,
        ];
    }

    public function verified(?User $user = null): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Verified,
            'verified_by' => $user?->id ?? User::factory()->admin(),
            'verified_at' => now(),
        ]);
    }

    public function rejected(?string $reason = 'Bukti transfer tidak terbaca'): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Rejected,
            'rejection_note' => $reason,
        ]);
    }
}
