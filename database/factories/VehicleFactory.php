<?php

namespace Database\Factories;

use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    public function definition(): array
    {
        $brands = ['Toyota', 'Honda', 'Mitsubishi', 'Suzuki', 'Daihatsu', 'Hyundai', 'Nissan'];
        $brand = fake()->randomElement($brands);

        return [
            'category_id' => VehicleCategory::factory(),
            'plate_number' => fake()->unique()->regexify('B [1-9]{1,4} [A-Z]{3}'),
            'brand' => $brand,
            'model' => fake()->word(),
            'year' => fake()->numberBetween(2020, 2024),
            'transmission' => fake()->randomElement(Transmission::cases()),
            'seats' => fake()->randomElement([5, 7, 8]),
            'fuel_type' => fake()->randomElement(['Bensin', 'Diesel']),
            'daily_rate' => fake()->randomElement([350000, 450000, 550000, 750000, 1000000]),
            'status' => VehicleStatus::Available,
            'photo_path' => null,
            'description' => fake()->sentence(),
        ];
    }

    public function available(): static
    {
        return $this->state(fn () => ['status' => VehicleStatus::Available]);
    }

    public function rented(): static
    {
        return $this->state(fn () => ['status' => VehicleStatus::Rented]);
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => VehicleStatus::Maintenance]);
    }
}
