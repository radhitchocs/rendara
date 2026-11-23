<?php

namespace Database\Factories;

use App\Enums\VehicleType;
use App\Models\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VehicleCategory>
 */
class VehicleCategoryFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->word().' '.fake()->word();

        return [
            'type' => VehicleType::Car,
            'name' => ucfirst($name),
            'slug' => Str::slug($name),
        ];
    }

    public function car(): static
    {
        return $this->state(fn () => ['type' => VehicleType::Car]);
    }

    public function motorcycle(): static
    {
        return $this->state(fn () => ['type' => VehicleType::Motorcycle]);
    }
}
