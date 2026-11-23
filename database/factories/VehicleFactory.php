<?php

namespace Database\Factories;

use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Partner;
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
            'partner_id' => Partner::factory(),
            'category_id' => VehicleCategory::factory()->car(),
            'plate_number' => fake()->unique()->regexify('L [1-9]{1,4} [A-Z]{2,3}'),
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

    public function car(): static
    {
        return $this->state(fn () => [
            'category_id' => VehicleCategory::factory()->car(),
            'seats' => fake()->randomElement([5, 7, 8]),
        ]);
    }

    public function motorcycle(): static
    {
        $motorBrands = ['Honda', 'Yamaha', 'Suzuki', 'Kawasaki', 'Vespa'];

        return $this->state(fn () => [
            'category_id' => VehicleCategory::factory()->motorcycle(),
            'brand' => fake()->randomElement($motorBrands),
            'seats' => 2,
            'fuel_type' => 'Bensin',
            'daily_rate' => fake()->randomElement([80000, 100000, 120000, 150000]),
        ]);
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
