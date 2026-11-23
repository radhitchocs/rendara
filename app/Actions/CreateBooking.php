<?php

namespace App\Actions;

use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Exceptions\InvalidOperationException;
use App\Exceptions\ScheduleOverlapException;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Rental;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateBooking
{
    /**
     * Create a new booking online with DB transaction and PostgreSQL constraint handling.
     *
     * @param array{
     *     vehicle_id: int,
     *     driver_id?: ?int,
     *     start_date: string,
     *     end_date: string,
     *     customer: array{
     *         name: string,
     *         phone: string,
     *         email?: ?string,
     *         nik: string,
     *         driver_license_no?: ?string,
     *         address: string,
     *     },
     *     notes?: ?string,
     * } $data
     */
    public function execute(array $data): Rental
    {
        $vehicle = Vehicle::with(['partner', 'category'])->findOrFail($data['vehicle_id']);

        if (! $vehicle->partner || ! $vehicle->partner->is_active) {
            throw new InvalidOperationException('Mitra rental sedang tidak aktif atau tidak melayani pemesanan saat ini.');
        }

        if ($vehicle->status === VehicleStatus::Maintenance) {
            throw new InvalidOperationException('Kendaraan sedang dalam masa perawatan dan tidak dapat dipesan.');
        }

        $driverId = $data['driver_id'] ?? null;
        $driver = $driverId ? Driver::findOrFail($driverId) : null;

        // Opsi sopir hanya berlaku untuk mobil
        if ($driverId && $vehicle->isMotorcycle()) {
            throw new InvalidOperationException('Layanan sopir hanya tersedia untuk kendaraan mobil.');
        }

        // Sopir harus berasal dari mitra yang sama dengan kendaraan
        if ($driver && $driver->partner_id !== $vehicle->partner_id) {
            throw new InvalidOperationException('Sopir harus berasal dari mitra yang sama dengan kendaraan.');
        }

        $startDate = Carbon::parse($data['start_date'])->toDateString();
        $endDate = Carbon::parse($data['end_date'])->toDateString();

        if ($endDate < $startDate) {
            throw new InvalidOperationException('Tanggal kembali tidak boleh lebih awal dari tanggal ambil.');
        }

        // Jika mobil tanpa sopir, no. SIM wajib diisi
        if ($vehicle->isCar() && ! $driverId && empty($data['customer']['driver_license_no'])) {
            throw new InvalidOperationException('Nomor SIM wajib diisi jika memilih sewa mobil tanpa sopir (lepas kunci).');
        }

        try {
            return DB::transaction(function () use ($data, $vehicle, $driver, $startDate, $endDate) {
                // 1. Update or create customer based on unique NIK
                $customerData = $data['customer'];
                $customer = Customer::updateOrCreate(
                    ['nik' => $customerData['nik']],
                    [
                        'name' => $customerData['name'],
                        'phone' => $customerData['phone'],
                        'email' => $customerData['email'] ?? null,
                        'driver_license_no' => $customerData['driver_license_no'] ?? null,
                        'address' => $customerData['address'],
                    ]
                );

                // 2. Calculate total using the PostgreSQL stored function
                $totalResult = DB::selectOne(
                    'SELECT fn_calculate_total(?, ?, ?::date, ?::date) AS total',
                    [$vehicle->id, $driver?->id, $startDate, $endDate]
                );
                $totalAmount = (float) $totalResult->total;

                // 3. Generate unique booking code
                $bookingCode = 'RND-'.strtoupper(Str::random(8));
                while (Rental::where('booking_code', $bookingCode)->exists()) {
                    $bookingCode = 'RND-'.strtoupper(Str::random(8));
                }

                // 4. Expiration time from config
                $expireHours = config('rendara.rental.expire_hours', 24);
                $expiresAt = now()->addHours($expireHours);

                // 5. Create Rental record
                return Rental::create([
                    'booking_code' => $bookingCode,
                    'customer_id' => $customer->id,
                    'vehicle_id' => $vehicle->id,
                    'driver_id' => $driver?->id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'status' => RentalStatus::PendingPayment,
                    'daily_rate_snapshot' => $vehicle->daily_rate,
                    'driver_fee_snapshot' => $driver?->daily_fee ?? 0,
                    'total_amount' => $totalAmount,
                    'notes' => $data['notes'] ?? null,
                    'expires_at' => $expiresAt,
                ]);
            });
        } catch (QueryException $e) {
            // PostgreSQL exclusion constraint violation is SQLSTATE 23P01
            if ($e->getCode() === '23P01') {
                throw new ScheduleOverlapException;
            }

            throw $e;
        }
    }
}
