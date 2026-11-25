<?php

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PenaltyType;
use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\RentalBalance;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Pdo\Pgsql;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->partner = Partner::create([
        'name' => 'Mitra Utama Surabaya',
        'slug' => 'mitra-utama-sby',
        'address' => 'Jl. Rungkut Madya No. 10, Surabaya',
        'latitude' => -7.329200,
        'longitude' => 112.786500,
        'phone' => '031-8700001',
        'whatsapp' => '628123400001',
        'opening_hours' => [
            'senin' => ['open' => '08:00', 'close' => '21:00'],
            'minggu' => ['open' => '08:00', 'close' => '17:00'],
        ],
        'bank_name' => 'BCA',
        'bank_account_no' => '1234567890',
        'bank_account_holder' => 'Mitra Utama',
        'is_active' => true,
    ]);

    $this->category = VehicleCategory::create([
        'type' => VehicleType::Car,
        'name' => 'MPV Test',
        'slug' => 'mpv-test',
    ]);

    $this->motoCategory = VehicleCategory::create([
        'type' => VehicleType::Motorcycle,
        'name' => 'Matic Test',
        'slug' => 'matic-test',
    ]);

    $this->vehicle = Vehicle::create([
        'partner_id' => $this->partner->id,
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

    $this->motorcycle = Vehicle::create([
        'partner_id' => $this->partner->id,
        'category_id' => $this->motoCategory->id,
        'plate_number' => 'L 8888 MOT',
        'brand' => 'Honda',
        'model' => 'Vario 160',
        'year' => 2023,
        'transmission' => 'automatic',
        'seats' => 2,
        'fuel_type' => 'Bensin',
        'daily_rate' => 90000,
        'status' => VehicleStatus::Available,
    ]);

    $this->driver = Driver::create([
        'partner_id' => $this->partner->id,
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
    expect($caughtException->getCode())->toBe('23P01');
});

test('cancelled rental does not block a new rental on overlapping dates', function () {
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
        'partner_id' => $this->partner->id,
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
            'driver_id' => $this->driver->id,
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
            'end_date' => '2026-09-08',
            'status' => RentalStatus::PendingPayment,
            'daily_rate_snapshot' => 400000,
            'driver_fee_snapshot' => 0,
            'total_amount' => 400000,
        ]);
    } catch (QueryException $e) {
        $caughtException = $e;
    }

    expect($caughtException)->not->toBeNull();
    expect($caughtException->getCode())->toBe('23514');
});

test('postgresql functions return correct values', function () {
    // 1. fn_rental_days
    $days = DB::selectOne("SELECT fn_rental_days('2026-10-01'::date, '2026-10-05'::date) AS days")->days;
    expect((int) $days)->toBe(5);

    // 2. fn_calculate_total without driver
    $totalWithoutDriver = DB::selectOne(
        "SELECT fn_calculate_total(?, NULL, '2026-10-01'::date, '2026-10-05'::date) AS total",
        [$this->vehicle->id]
    )->total;
    expect((float) $totalWithoutDriver)->toBe(2000000.0);

    // 3. fn_calculate_total with driver
    $totalWithDriver = DB::selectOne(
        "SELECT fn_calculate_total(?, ?, '2026-10-01'::date, '2026-10-05'::date) AS total",
        [$this->vehicle->id, $this->driver->id]
    )->total;
    expect((float) $totalWithDriver)->toBe(2750000.0);

    // 4. fn_available_vehicles with optional type and partner
    $availableAll = DB::select("SELECT * FROM fn_available_vehicles('2026-11-01'::date, '2026-11-05'::date)");
    expect(count($availableAll))->toBe(2);

    $availableCars = DB::select("SELECT * FROM fn_available_vehicles('2026-11-01'::date, '2026-11-05'::date, 'car')");
    expect(count($availableCars))->toBe(1);

    $availableMotos = DB::select("SELECT * FROM fn_available_vehicles('2026-11-01'::date, '2026-11-05'::date, 'motorcycle')");
    expect(count($availableMotos))->toBe(1);
});

test('spatial functions fn_distance_km and fn_partners_nearby work properly', function () {
    // Distance between Rungkut Madya (-7.3292, 112.7865) and Rungkut Asri (-7.3211, 112.7798) is ~1.17 km
    $dist = DB::selectOne('SELECT fn_distance_km(-7.3292, 112.7865, -7.3211, 112.7798) AS dist')->dist;
    expect((float) $dist)->toBeGreaterThan(0.5);
    expect((float) $dist)->toBeLessThan(2.0);

    // Create another partner further away (Gubeng: ~6.9 km)
    $partnerGubeng = Partner::create([
        'name' => 'Mitra Gubeng',
        'slug' => 'mitra-gubeng',
        'address' => 'Jl. Raya Gubeng',
        'latitude' => -7.2758,
        'longitude' => 112.7533,
        'phone' => '031-500001',
        'whatsapp' => '62812300002',
        'opening_hours' => ['senin' => ['open' => '08:00', 'close' => '20:00']],
        'bank_name' => 'BCA',
        'bank_account_no' => '99887766',
        'bank_account_holder' => 'Mitra Gubeng',
        'is_active' => true,
    ]);

    // Query nearby within 5 km: only partner 1
    $nearby5km = DB::select('SELECT * FROM fn_partners_nearby(-7.3292, 112.7865, 5.0)');
    expect(count($nearby5km))->toBe(1);
    expect((int) $nearby5km[0]->partner_id)->toBe($this->partner->id);

    // Query nearby within 10 km: both partners, ordered closest first
    $nearby10km = DB::select('SELECT * FROM fn_partners_nearby(-7.3292, 112.7865, 10.0)');
    expect(count($nearby10km))->toBe(2);
    expect((int) $nearby10km[0]->partner_id)->toBe($this->partner->id);
    expect((int) $nearby10km[1]->partner_id)->toBe($partnerGubeng->id);
});

test('trigger trg_rentals_validate_partner_and_type rejects driver for motorcycle', function () {
    $motoException = null;
    try {
        Rental::create([
            'booking_code' => 'RND-MOTO-DRV',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->motorcycle->id,
            'driver_id' => $this->driver->id, // Invalid: motorcycle cannot have driver
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-22',
            'status' => RentalStatus::PendingPayment,
            'daily_rate_snapshot' => 90000,
            'driver_fee_snapshot' => 150000,
            'total_amount' => 720000,
        ]);
    } catch (QueryException $e) {
        $motoException = $e;
    }

    expect($motoException)->not->toBeNull();
    expect($motoException->getMessage())->toContain('Layanan sopir hanya tersedia untuk kendaraan mobil');
});

test('trigger trg_rentals_validate_partner_and_type rejects driver from different partner', function () {
    $otherPartner = Partner::factory()->create();
    $otherDriver = Driver::create([
        'partner_id' => $otherPartner->id,
        'name' => 'Driver Other Partner',
        'phone' => '081199990000',
        'daily_fee' => 175000,
        'is_active' => true,
    ]);

    $crossPartnerException = null;
    try {
        Rental::create([
            'booking_code' => 'RND-CROSS-DRV',
            'customer_id' => $this->customer->id,
            'vehicle_id' => $this->vehicle->id, // Belongs to $this->partner
            'driver_id' => $otherDriver->id, // Belongs to $otherPartner!
            'start_date' => '2026-11-20',
            'end_date' => '2026-11-22',
            'status' => RentalStatus::PendingPayment,
            'daily_rate_snapshot' => 400000,
            'driver_fee_snapshot' => 175000,
            'total_amount' => 1725000,
        ]);
    } catch (QueryException $e) {
        $crossPartnerException = $e;
    }

    expect($crossPartnerException)->not->toBeNull();
    expect($crossPartnerException->getMessage())->toContain('Sopir harus berasal dari mitra yang sama dengan kendaraan');
});

test('trigger trg_rentals_validate_partner_and_type allows driver from same partner for car', function () {
    $validRental = Rental::create([
        'booking_code' => 'RND-VALID-DRV',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'driver_id' => $this->driver->id,
        'start_date' => '2026-11-20',
        'end_date' => '2026-11-22',
        'status' => RentalStatus::PendingPayment,
        'daily_rate_snapshot' => 400000,
        'driver_fee_snapshot' => 150000,
        'total_amount' => 1650000,
    ]);

    expect($validRental->exists)->toBeTrue();
});

test('view v_partner_map correctly calculates cars, motorcycles, and rates', function () {
    $row = DB::table('v_partner_map')->where('id', $this->partner->id)->first();

    expect($row)->not->toBeNull();
    expect((int) $row->cars_count)->toBe(1);
    expect((int) $row->motorcycles_count)->toBe(1);
    expect((float) $row->min_daily_rate_car)->toBe(400000.0);
    expect((float) $row->min_daily_rate_motorcycle)->toBe(90000.0);
    expect((float) $row->starting_price)->toBe(90000.0);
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

    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);

    $rental->update(['status' => RentalStatus::Active]);
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Rented);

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

    $rental->update([
        'status' => RentalStatus::Completed,
        'returned_at' => Carbon::parse('2026-12-14 15:00:00'),
    ]);

    $penalty = $rental->penalties()->where('type', PenaltyType::Late)->first();
    expect($penalty)->not->toBeNull();
    expect((float) $penalty->amount)->toBe(1200000.0);
    expect($penalty->notes)->toContain('2 hari');
});

test('trigger syncs vehicle status on maintenance operations', function () {
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);

    $maintenance = Maintenance::create([
        'vehicle_id' => $this->vehicle->id,
        'description' => 'Ganti kampas rem',
        'cost' => 500000,
        'started_at' => '2026-05-01',
        'finished_at' => null,
    ]);

    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Maintenance);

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

    $rental->penalties()->create([
        'type' => PenaltyType::Fuel,
        'amount' => 150000,
        'notes' => 'BBM kurang 2 bar',
    ]);

    Payment::create([
        'rental_id' => $rental->id,
        'type' => PaymentType::Dp,
        'amount' => 500000,
        'method' => 'transfer',
        'sender_name' => 'Customer Test',
        'status' => PaymentStatus::Verified,
        'verified_at' => '2026-04-01 10:00:00',
    ]);

    $balance = RentalBalance::where('rental_id', $rental->id)->first();
    expect($balance)->not->toBeNull();
    expect((float) $balance->total_amount)->toBe(1200000.0);
    expect((float) $balance->total_penalty)->toBe(150000.0);
    expect((float) $balance->grand_total)->toBe(1350000.0);
    expect((float) $balance->total_paid)->toBe(500000.0);
    expect((float) $balance->balance_due)->toBe(850000.0);

    $revenueRow = DB::table('v_monthly_revenue')->where('month', '2026-04')->first();
    expect($revenueRow)->not->toBeNull();
    expect((float) $revenueRow->total_revenue)->toBe(500000.0);
    expect((int) $revenueRow->total_transactions)->toBe(1);
});

test('boolean filters work on a transaction-pooler connection (DB_DISABLE_PREPARES)', function () {
    $option = defined('Pdo\Pgsql::ATTR_DISABLE_PREPARES') ? Pgsql::ATTR_DISABLE_PREPARES : PDO::PGSQL_ATTR_DISABLE_PREPARES;
    config(['database.connections.pgsql_pooler' => array_merge(config('database.connections.pgsql'), [
        'options' => [$option => true],
    ])]);

    $count = DB::connection('pgsql_pooler')->table('partners')->where('is_active', true)->count();

    expect($count)->toBeInt();
    DB::purge('pgsql_pooler');
});
