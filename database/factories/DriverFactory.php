<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Driver>
 */
class DriverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'partner_id' => Partner::factory(),
            'name' => fake()->name('male'),
            'phone' => '08'.fake()->numerify('##########'),
            'daily_fee' => fake()->randomElement([150000, 200000, 250000]),
            'is_active' => true,
        ];
    }
}
