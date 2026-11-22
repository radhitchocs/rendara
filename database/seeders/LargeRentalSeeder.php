<?php

namespace Database\Seeders;

use App\Enums\RentalStatus;
use App\Models\Customer;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LargeRentalSeeder extends Seeder
{
    /**
     * Generate 20,000 historical and completed rentals for index performance testing
     * and PostgreSQL EXPLAIN ANALYZE demonstration.
     */
    public function run(): void
    {
        $this->command?->info('Seeding 20,000 rental records in batches...');

        $customers = Customer::pluck('id')->all();
        if (empty($customers)) {
            $customer = Customer::create([
                'name' => 'Demo Benchmark Customer',
                'phone' => '089999999999',
                'nik' => '3171019999999999',
                'address' => 'Jakarta Benchmark',
            ]);
            $customers = [$customer->id];
        }

        $vehicles = Vehicle::pluck('id')->all();
        if (empty($vehicles)) {
            $this->command?->error('No vehicles found. Please run DatabaseSeeder first.');

            return;
        }

        $totalRecords = 20000;
        $batchSize = 1000;
        $baseDate = Carbon::create(2015, 1, 1);
        $totalVehicles = count($vehicles);
        $totalCustomers = count($customers);

        for ($b = 0; $b < $totalRecords / $batchSize; $b++) {
            $batch = [];
            for ($i = 0; $i < $batchSize; $i++) {
                $recordIndex = ($b * $batchSize) + $i;
                $vehicleId = $vehicles[$recordIndex % $totalVehicles];
                $customerId = $customers[$recordIndex % $totalCustomers];

                // Spread rentals sequentially per vehicle so they don't overlap
                $dayOffset = (int) floor($recordIndex / $totalVehicles) * 4;
                $startDate = (clone $baseDate)->addDays($dayOffset);
                $endDate = (clone $startDate)->addDays(2);
                $returnedAt = (clone $endDate)->setTime(17, 0);

                $dailyRate = 450000;
                $days = 3;
                $totalAmount = $dailyRate * $days;

                $batch[] = [
                    'booking_code' => 'RND-BENCH-'.str_pad((string) ($recordIndex + 1), 6, '0', STR_PAD_LEFT),
                    'customer_id' => $customerId,
                    'vehicle_id' => $vehicleId,
                    'driver_id' => null,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'returned_at' => $returnedAt,
                    'status' => RentalStatus::Completed->value,
                    'daily_rate_snapshot' => $dailyRate,
                    'driver_fee_snapshot' => 0,
                    'total_amount' => $totalAmount,
                    'odometer_start' => 10000 + ($dayOffset * 50),
                    'odometer_end' => 10000 + ($dayOffset * 50) + 180,
                    'notes' => 'Historical benchmark data record #'.($recordIndex + 1),
                    'expires_at' => null,
                    'created_at' => $startDate,
                    'updated_at' => $returnedAt,
                ];
            }

            DB::table('rentals')->insert($batch);
            $this->command?->info('Inserted '.(($b + 1) * $batchSize).' / '.$totalRecords.' records...');
        }

        $this->command?->info('LargeRentalSeeder completed: 20,000 rentals seeded.');
    }
}
