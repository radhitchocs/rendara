<?php

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PenaltyType;
use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalBalance;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->category = VehicleCategory::create([
        'name' => 'MPV Test',
        'slug' => 'mpv-test',
    ]);

    $this->vehicle = Vehicle::create([
        'category_id' => $this->category->id,
        'plate_number' => 'B 9999 TST',
        'brand' => 'Toyota',
        'model' => 'Avanza Test',
        'year' => 2023,
        'transmission' => 'automatic',
        'seats' => 7,
        'fuel_type' => 'Bensin',
        'daily_rate' => 400000,
        'status' => VehicleStatus::Available,
    ]);

    $this->driver = Driver::create([
        'name' => 'Driver Test',
        'phone' => '08999888777',
        'daily_fee' => 150000,
        'is_active' => true,
    ]);

    $this->customer = Customer::create([
        'name' => 'Customer Test',
        'phone' => '08123456789',
        'email' => 'customer.test@example.com',
        'nik' => '3171012345678901',
        'address' => 'Jl. Pengujian No. 1',
    ]);
});

test('vehicle exclusion constraint prevents overlapping rentals with active or pending status', function () {
    // 1. Create first rental: 2026-06-10 to 2026-06-15 (status pending_payment)
    Rental::create([
        'booking_code' => 'RND-TST001',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-06-10',
        'end_date' => '2026-06-15',
        'status' => RentalStatus::PendingPayment,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 2400000,
    ]);

    // 2. Attempt to create overlapping rental: 2026-06-12 to 2026-06-17 on same vehicle
    $caughtException = null;

    try {
        Rental::create([
            'booking_code' => 'RND-TST002',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'start_date' => '2026-06-12',
            'end_date' => '2026-06-17',
            'status' => RentalStatus::PendingPayment,
            'daily_rate_snapshot' => 400000,
            'driver_fee_snapshot' => 0,
            'total_amount' => 2400000,
        ]);
    } catch (QueryException $e) {
        $caughtException = $e;
    }

    expect($caughtException)->not->toBeNull();
    // PostgreSQL exclusion constraint violation SQLSTATE is 23P01
    expect($caughtException->getCode())->toBe('23P01');
});

test('cancelled rental does not block a new rental on overlapping dates', function () {
    // 1. Create a cancelled rental
    $cancelled = Rental::create([
        'booking_code' => 'RND-CAN001',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-05',
        'status' => RentalStatus::Cancelled,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 2000000,
    ]);

    // 2. New rental on exact same dates should succeed without error
    $newRental = Rental::create([
        'booking_code' => 'RND-NEW001',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-07-01',
        'end_date' => '2026-07-05',
        'status' => RentalStatus::PendingPayment,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 2000000,
    ]);

    expect($newRental->exists)->toBeTrue();
    expect($newRental->id)->toBeGreaterThan($cancelled->id);
});

test('driver exclusion constraint prevents overlapping bookings for the same driver', function () {
    $vehicle2 = Vehicle::create([
        'category_id' => $this->category->id,
        'plate_number' => 'B 8888 TST',
        'brand' => 'Honda',
        'model' => 'Mobilio',
        'year' => 2022,
        'transmission' => 'automatic',
        'seats' => 7,
        'fuel_type' => 'Bensin',
        'daily_rate' => 380000,
        'status' => VehicleStatus::Available,
    ]);

    Rental::create([
        'booking_code' => 'RND-DRV001',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'driver_id' => $this->driver->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-08-05',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 150000,
        'total_amount' => 2750000,
    ]);

    $caughtException = null;

    try {
        Rental::create([
            'booking_code' => 'RND-DRV002',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $vehicle2->id,
            'driver_id' => $this->driver->id, // Same driver on overlapping dates!
            'start_date' => '2026-08-03',
            'end_date' => '2026-08-07',
            'status' => RentalStatus::PendingPayment,
            'daily_rate_snapshot' => 380000,
            'driver_fee_snapshot' => 150000,
            'total_amount' => 2650000,
        ]);
    } catch (QueryException $e) {
        $caughtException = $e;
    }

    expect($caughtException)->not->toBeNull();
    expect($caughtException->getCode())->toBe('23P01');
});

test('check constraint prevents rental with end_date earlier than start_date', function () {
    $caughtException = null;

    try {
        Rental::create([
            'booking_code' => 'RND-INV001',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id,
            'start_date' => '2026-09-10',
            'end_date' => '2026-09-08', // Invalid: end_date < start_date
            'status' => RentalStatus::PendingPayment,
            'daily_rate_snapshot' => 400000,
            'driver_fee_snapshot' => 0,
            'total_amount' => 400000,
        ]);
    } catch (QueryException $e) {
        $caughtException = $e;
    }

    expect($caughtException)->not->toBeNull();
    expect($caughtException->getCode())->toBe('23514'); // check_violation
});

test('postgresql functions return correct values', function () {
    // 1. fn_rental_days
    $days = DB::selectOne("SELECT fn_rental_days('2026-10-01'::date, '2026-10-05'::date) AS days")->days;
    expect((int) $days)->toBe(5);

    // 2. fn_calculate_total without driver (400k * 5 days = 2,000,000)
    $totalWithoutDriver = DB::selectOne(
        "SELECT fn_calculate_total(?, NULL, '2026-10-01'::date, '2026-10-05'::date) AS total",
        [$this->vehicle->id]
    )->total;
    expect((float) $totalWithoutDriver)->toBe(2000000.0);

    // 3. fn_calculate_total with driver ((400k + 150k) * 5 days = 2,750,000)
    $totalWithDriver = DB::selectOne(
        "SELECT fn_calculate_total(?, ?, '2026-10-01'::date, '2026-10-05'::date) AS total",
        [$this->vehicle->id, $this->driver->id]
    )->total;
    expect((float) $totalWithDriver)->toBe(2750000.0);

    // 4. fn_available_vehicles
    $availableBefore = DB::select("SELECT * FROM fn_available_vehicles('2026-11-01'::date, '2026-11-05'::date)");
    expect(count($availableBefore))->toBe(1);

    // Book the vehicle for 2026-11-02 to 2026-11-04
    Rental::create([
        'booking_code' => 'RND-AV001',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-11-02',
        'end_date' => '2026-11-04',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1200000,
    ]);

    // Now for overlapping date range 2026-11-01 to 2026-11-05, vehicle should no longer be returned
    $availableAfter = DB::select("SELECT * FROM fn_available_vehicles('2026-11-01'::date, '2026-11-05'::date)");
    expect(count($availableAfter))->toBe(0);

    // But for non-overlapping date range 2026-11-10 to 2026-11-15, vehicle should be available
    $availableLater = DB::select("SELECT * FROM fn_available_vehicles('2026-11-10'::date, '2026-11-15'::date)");
    expect(count($availableLater))->toBe(1);
});

test('trigger syncs vehicle status on rental status updates', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-SYNC01',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-03',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1200000,
    ]);

    // Initial vehicle status is available
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);

    // When rental is updated to active -> trigger sets vehicle to rented
    $rental->update(['status' => RentalStatus::Active]);
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Rented);

    // When rental is updated to completed -> trigger sets vehicle back to available
    $rental->update(['status' => RentalStatus::Completed]);
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);
});

test('trigger automatically generates late penalty when vehicle is returned past end_date', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-PEN001',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-12',
        'status' => RentalStatus::Active,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1200000,
    ]);

    // Return 2 days late: returned_at is 2026-12-14
    $rental->update([
        'status' => RentalStatus::Completed,
        'returned_at' => Carbon::parse('2026-12-14 15:00:00'),
    ]);

    // Check penalty table: trigger should have inserted a late penalty
    // 2 days * 400,000 * 1.5 = 1,200,000
    $penalty = $rental->penalties()->where('type', PenaltyType::Late)->first();
    expect($penalty)->not->toBeNull();
    expect((float) $penalty->amount)->toBe(1200000.0);
    expect($penalty->notes)->toContain('2 hari');
});

test('trigger syncs vehicle status on maintenance operations', function () {
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);

    // 1. Insert maintenance without finished_at -> vehicle becomes maintenance
    $maintenance = Maintenance::create([
        'vehicle_id' => $this->vehicle->id,
        'description' => 'Ganti kampas rem',
        'cost' => 500000,
        'started_at' => '2026-05-01',
        'finished_at' => null,
    ]);

    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Maintenance);

    // 2. Finish maintenance -> vehicle becomes available
    $maintenance->update([
        'finished_at' => '2026-05-02',
    ]);

    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);
});

test('database views v_monthly_revenue and v_rental_balance calculate correctly', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-VIEW01',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-04-01',
        'end_date' => '2026-04-03',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1200000,
    ]);

    // Add a penalty
    $rental->penalties()->create([
        'type' => PenaltyType::Fuel,
        'amount' => 150000,
        'notes' => 'BBM kurang 2 bar',
    ]);

    // Add verified partial payment
    Payment::create([
        'rental_id' => $rental->id,
        'type' => PaymentType::Dp,
        'amount' => 500000,
        'method' => 'transfer',
        'sender_name' => 'Customer Test',
        'status' => PaymentStatus::Verified,
        'verified_at' => '2026-04-01 10:00:00',
    ]);

    // Test v_rental_balance
    $balance = RentalBalance::where('rental_id', $rental->id)->first();
    expect($balance)->not->toBeNull();
    expect((float) $balance->total_amount)->toBe(1200000.0);
    expect((float) $balance->total_penalty)->toBe(150000.0);
    expect((float) $balance->grand_total)->toBe(1350000.0);
    expect((float) $balance->total_paid)->toBe(500000.0);
    expect((float) $balance->balance_due)->toBe(850000.0); // 1350000 - 500000

    // Test v_monthly_revenue
    $revenueRow = DB::table('v_monthly_revenue')->where('month', '2026-04')->first();
    expect($revenueRow)->not->toBeNull();
    expect((float) $revenueRow->total_revenue)->toBe(500000.0);
    expect((int) $revenueRow->total_transactions)->toBe(1);
});
