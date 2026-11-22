<?php

namespace Database\Factories;

use App\Enums\PenaltyType;
use App\Models\Penalty;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penalty>
 */
class PenaltyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'rental_id' => Rental::factory(),
            'type' => PenaltyType::Late,
            'amount' => 150000,
            'notes' => 'Keterlambatan 1 hari',
        ];
    }
}
