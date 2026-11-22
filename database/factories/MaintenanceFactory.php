<?php

namespace Database\Factories;

use App\Models\Maintenance;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Maintenance>
 */
class MaintenanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vehicle_id' => Vehicle::factory(),
            'description' => fake()->sentence(),
            'cost' => fake()->randomElement([250000, 500000, 750000, 1500000]),
            'started_at' => now()->subDays(2)->toDateString(),
            'finished_at' => null,
        ];
    }
}
