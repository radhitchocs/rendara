<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '08'.fake()->numerify('##########'),
            'email' => fake()->safeEmail(),
            'nik' => fake()->unique()->numerify('317101############'),
            'driver_license_no' => fake()->optional(0.8)->numerify('############'),
            'address' => fake()->address(),
        ];
    }
}
