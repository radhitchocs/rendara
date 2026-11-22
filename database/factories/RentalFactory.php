<?php

namespace Database\Factories;

use App\Enums\RentalStatus;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Rental>
 */
class RentalFactory extends Factory
{
    public function definition(): array
    {
        $startDate = Carbon::today()->addDays(fake()->numberBetween(1, 10));
        $endDate = (clone $startDate)->addDays(fake()->numberBetween(1, 5));
        $dailyRate = fake()->randomElement([350000, 500000, 750000]);
        $driverFee = fake()->randomElement([0, 150000]);
        $days = (int) $startDate->diffInDays($endDate) + 1;
        $totalAmount = ($dailyRate + $driverFee) * $days;

        return [
            'booking_code' => 'RND-'.strtoupper(Str::random(8)),
            'customer_id' => Customer::factory(),
            'vehicle_id' => Vehicle::factory(),
            'driver_id' => $driverFee > 0 ? Driver::factory() : null,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'returned_at' => null,
            'status' => RentalStatus::PendingPayment,
            'daily_rate_snapshot' => $dailyRate,
            'driver_fee_snapshot' => $driverFee,
            'total_amount' => $totalAmount,
            'odometer_start' => null,
            'odometer_end' => null,
            'notes' => fake()->optional()->sentence(),
            'expires_at' => now()->addHours(24),
        ];
    }

    public function status(RentalStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
