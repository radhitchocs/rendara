<?php

use App\Actions\CancelRental;
use App\Actions\CreateBooking;
use App\Actions\ExpirePendingRentals;
use App\Actions\RejectPayment;
use App\Actions\ReturnRental;
use App\Actions\StartRental;
use App\Actions\SubmitPaymentProof;
use App\Actions\VerifyPayment;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PenaltyType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Exceptions\InvalidOperationException;
use App\Exceptions\InvalidRentalStatusTransitionException;
use App\Exceptions\ScheduleOverlapException;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->partner = Partner::factory()->create([
        'name' => 'Mitra Utama Rent',
        'is_active' => true,
    ]);

    $this->category = VehicleCategory::create([
        'name' => 'SUV Test',
        'slug' => 'suv-test',
        'type' => VehicleType::Car,
    ]);

    $this->motoCategory = VehicleCategory::create([
        'name' => 'Matic Test',
        'slug' => 'matic-test',
        'type' => VehicleType::Motorcycle,
    ]);

    $this->vehicle = Vehicle::create([
        'partner_id' => $this->partner->id,
        'category_id' => $this->category->id,
        'plate_number' => 'B 1111 ACT',
        'brand' => 'Toyota',
        'model' => 'Fortuner',
        'year' => 2023,
        'transmission' => 'automatic',
        'seats' => 7,
        'fuel_type' => 'Diesel',
        'daily_rate' => 1000000,
        'status' => VehicleStatus::Available,
    ]);

    $this->motorcycle = Vehicle::create([
        'partner_id' => $this->partner->id,
        'category_id' => $this->motoCategory->id,
        'plate_number' => 'L 2222 ACT',
        'brand' => 'Honda',
        'model' => 'Vario 160',
        'year' => 2024,
        'transmission' => 'automatic',
        'seats' => 2,
        'fuel_type' => 'Bensin',
        'daily_rate' => 120000,
        'status' => VehicleStatus::Available,
    ]);

    $this->driver = Driver::create([
        'partner_id' => $this->partner->id,
        'name' => 'Sopir Handal',
        'phone' => '081234567899',
        'daily_fee' => 200000,
        'is_active' => true,
    ]);

    $this->admin = User::create([
        'name' => 'Admin Test',
        'email' => 'admin.act@rendara.com',
        'password' => 'secret',
        'role' => Role::Admin,
    ]);
});

test('CreateBooking creates booking and calculates total correctly', function () {
    $action = new CreateBooking;

    $rental = $action->execute([
        'vehicle_id' => $this->vehicle->id,
        'driver_id' => $this->driver->id,
        'start_date' => '2026-07-10',
        'end_date' => '2026-07-12', // 3 days
        'customer' => [
            'name' => 'Budi Sudarsono',
            'phone' => '08111222333',
            'email' => 'budi@example.com',
            'nik' => '3201010101900001',
            'address' => 'Jakarta Barat',
        ],
        'notes' => 'Tolong sediakan child seat.',
    ]);

    expect($rental->exists)->toBeTrue();
    expect($rental->status)->toBe(RentalStatus::PendingPayment);
    // (1,000,000 + 200,000) * 3 days = 3,600,000
    expect((float) $rental->total_amount)->toBe(3600000.0);
    expect($rental->customer->name)->toBe('Budi Sudarsono');
    expect($rental->expires_at)->not->toBeNull();
});

test('CreateBooking catches PostgreSQL 23P01 and throws ScheduleOverlapException', function () {
    $action = new CreateBooking;

    // 1. Create first booking
    $action->execute([
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-07-10',
        'end_date' => '2026-07-15',
        'customer' => [
            'name' => 'Customer A',
            'phone' => '0811111111',
            'nik' => '3201010101900002',
            'driver_license_no' => 'SIM-123',
            'address' => 'Jakarta',
        ],
    ]);

    // 2. Overlapping booking on same vehicle throws ScheduleOverlapException
    expect(fn () => $action->execute([
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-07-12',
        'end_date' => '2026-07-17',
        'customer' => [
            'name' => 'Customer B',
            'phone' => '0822222222',
            'nik' => '3201010101900003',
            'driver_license_no' => 'SIM-456',
            'address' => 'Depok',
        ],
    ]))->toThrow(ScheduleOverlapException::class);
});

test('CreateBooking validates driver license when no driver is selected', function () {
    $action = new CreateBooking;

    expect(fn () => $action->execute([
        'vehicle_id' => $this->vehicle->id,
        'driver_id' => null, // Lepas kunci
        'start_date' => '2026-07-20',
        'end_date' => '2026-07-22',
        'customer' => [
            'name' => 'Customer Without SIM',
            'phone' => '0833333333',
            'nik' => '3201010101900004',
            'driver_license_no' => null, // Missing SIM!
            'address' => 'Bogor',
        ],
    ]))->toThrow(InvalidOperationException::class);
});

test('CreateBooking rejects driver on motorcycle', function () {
    $action = new CreateBooking;

    expect(fn () => $action->execute([
        'vehicle_id' => $this->motorcycle->id,
        'driver_id' => $this->driver->id, // Cannot have driver for motorcycle
        'start_date' => '2026-07-20',
        'end_date' => '2026-07-22',
        'customer' => [
            'name' => 'Rider Test',
            'phone' => '0833333334',
            'nik' => '3201010101900005',
            'address' => 'Surabaya',
        ],
    ]))->toThrow(InvalidOperationException::class, 'Layanan sopir hanya tersedia untuk kendaraan mobil.');
});

test('CreateBooking rejects driver from different partner', function () {
    $otherPartner = Partner::factory()->create();
    $otherDriver = Driver::factory()->create(['partner_id' => $otherPartner->id]);

    $action = new CreateBooking;

    expect(fn () => $action->execute([
        'vehicle_id' => $this->vehicle->id,
        'driver_id' => $otherDriver->id,
        'start_date' => '2026-07-20',
        'end_date' => '2026-07-22',
        'customer' => [
            'name' => 'Customer Test',
            'phone' => '0833333335',
            'nik' => '3201010101900006',
            'address' => 'Surabaya',
        ],
    ]))->toThrow(InvalidOperationException::class, 'Sopir harus berasal dari mitra yang sama dengan kendaraan.');
});

test('CreateBooking rejects booking on inactive partner', function () {
    $this->partner->update(['is_active' => false]);

    $action = new CreateBooking;

    expect(fn () => $action->execute([
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-07-20',
        'end_date' => '2026-07-22',
        'customer' => [
            'name' => 'Customer Test',
            'phone' => '0833333336',
            'nik' => '3201010101900007',
            'driver_license_no' => 'SIM-999',
            'address' => 'Surabaya',
        ],
    ]))->toThrow(InvalidOperationException::class, 'Mitra rental sedang tidak aktif');
});

test('CreateBooking allows motorcycle booking without driver and without SIM', function () {
    $action = new CreateBooking;

    $rental = $action->execute([
        'vehicle_id' => $this->motorcycle->id,
        'start_date' => '2026-07-25',
        'end_date' => '2026-07-27', // 3 days
        'customer' => [
            'name' => 'Motorcycle Rider',
            'phone' => '0833333338',
            'nik' => '3201010101900008',
            'driver_license_no' => null, // SIM not strictly required for motorcycle booking form
            'address' => 'Surabaya Timur',
        ],
    ]);

    expect($rental->exists)->toBeTrue();
    expect($rental->status)->toBe(RentalStatus::PendingPayment);
    // 120,000 * 3 = 360,000
    expect((float) $rental->total_amount)->toBe(360000.0);
});

test('SubmitPaymentProof uploads proof and transitions rental to awaiting_verification', function () {
    Storage::fake('public');

    $rental = Rental::create([
        'booking_code' => 'RND-SUB001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-08-03',
        'status' => RentalStatus::PendingPayment,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
    ]);

    $action = new SubmitPaymentProof;
    $file = UploadedFile::fake()->image('bukti_transfer.jpg');

    $payment = $action->execute($rental, [
        'sender_name' => 'Agus Budiman',
        'amount' => 3000000,
        'proof_file' => $file,
        'type' => PaymentType::Full,
    ]);

    expect($payment->exists)->toBeTrue();
    expect($payment->status)->toBe(PaymentStatus::Pending);
    expect($rental->fresh()->status)->toBe(RentalStatus::AwaitingVerification);
    expect($payment->proof_path)->not->toBeNull();
});

test('SubmitPaymentProof rejects transition from non-pending status', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-SUB002',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-08-10',
        'end_date' => '2026-08-12',
        'status' => RentalStatus::Active, // Cannot upload proof if already active
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
    ]);

    $action = new SubmitPaymentProof;

    expect(fn () => $action->execute($rental, [
        'sender_name' => 'Agus',
        'amount' => 3000000,
        'proof_file' => 'test.jpg',
    ]))->toThrow(InvalidRentalStatusTransitionException::class);
});

test('VerifyPayment confirms rental and records verifier', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-VER001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-08-15',
        'end_date' => '2026-08-17',
        'status' => RentalStatus::AwaitingVerification,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
    ]);

    $payment = Payment::create([
        'rental_id' => $rental->id,
        'type' => PaymentType::Full,
        'amount' => 3000000,
        'method' => 'transfer',
        'sender_name' => 'Pengirim Test',
        'status' => PaymentStatus::Pending,
    ]);

    $action = new VerifyPayment;
    $verifiedPayment = $action->execute($payment, $this->admin);

    expect($verifiedPayment->status)->toBe(PaymentStatus::Verified);
    expect($verifiedPayment->verified_by)->toBe($this->admin->id);
    expect($verifiedPayment->verified_at)->not->toBeNull();
    expect($rental->fresh()->status)->toBe(RentalStatus::Confirmed);
});

test('RejectPayment reverts rental to pending_payment and records note', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-REJ001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-08-20',
        'end_date' => '2026-08-22',
        'status' => RentalStatus::AwaitingVerification,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
    ]);

    $payment = Payment::create([
        'rental_id' => $rental->id,
        'type' => PaymentType::Full,
        'amount' => 3000000,
        'method' => 'transfer',
        'sender_name' => 'Pengirim Test',
        'status' => PaymentStatus::Pending,
    ]);

    $action = new RejectPayment;
    $rejectedPayment = $action->execute($payment, $this->admin, 'Nominal bukti transfer tidak cocok.');

    expect($rejectedPayment->status)->toBe(PaymentStatus::Rejected);
    expect($rejectedPayment->rejection_note)->toBe('Nominal bukti transfer tidak cocok.');
    // Rental reverts to pending_payment so user can re-upload
    expect($rental->fresh()->status)->toBe(RentalStatus::PendingPayment);
    expect($rental->fresh()->expires_at)->not->toBeNull();
});

test('StartRental activates rental and records starting odometer', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-STR001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-08-25',
        'end_date' => '2026-08-27',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
    ]);

    $action = new StartRental;
    $startedRental = $action->execute($rental, 45200, 'Kondisi bodi mulus tanpa cacat.');

    expect($startedRental->status)->toBe(RentalStatus::Active);
    expect($startedRental->odometer_start)->toBe(45200);
    // Trigger automatically set vehicle to rented
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Rented);
});

test('ReturnRental completes rental and records ending odometer', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-RET001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-09-01',
        'end_date' => '2026-09-03',
        'status' => RentalStatus::Active,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
        'odometer_start' => 45200,
    ]);

    $action = new ReturnRental;
    $returnedRental = $action->execute(
        $rental,
        45650,
        Carbon::parse('2026-09-03 16:00:00'),
        [['type' => PenaltyType::Fuel, 'amount' => 100000, 'notes' => 'BBM kurang 1 bar']]
    );

    expect($returnedRental->status)->toBe(RentalStatus::Completed);
    expect($returnedRental->odometer_end)->toBe(45650);
    expect($returnedRental->penalties()->count())->toBe(1);
    expect((float) $returnedRental->penalties()->first()->amount)->toBe(100000.0);
    // Trigger automatically set vehicle back to available
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);
});

test('ReturnRental throws exception when odometer_end is less than odometer_start', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-RET002',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-09-05',
        'end_date' => '2026-09-07',
        'status' => RentalStatus::Active,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
        'odometer_start' => 50000,
    ]);

    $action = new ReturnRental;

    expect(fn () => $action->execute($rental, 49000))->toThrow(InvalidOperationException::class);
});

test('CancelRental cancels rental and frees slot', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-CNC001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-09-10',
        'end_date' => '2026-09-12',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
    ]);

    $action = new CancelRental;
    $cancelledRental = $action->execute($rental, 'Pelanggan minta ganti hari');

    expect($cancelledRental->status)->toBe(RentalStatus::Cancelled);
    expect($cancelledRental->notes)->toContain('Pelanggan minta ganti hari');
});

test('ExpirePendingRentals expires overdue pending bookings via action, artisan command, and webhook', function () {
    // 1. Create one expired rental
    $expiredRental = Rental::create([
        'booking_code' => 'RND-EXP001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-09-15',
        'end_date' => '2026-09-17',
        'status' => RentalStatus::PendingPayment,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
        'expires_at' => now()->subHour(), // Expired 1 hour ago
    ]);

    // 2. Create one active not-expired rental
    $validRental = Rental::create([
        'booking_code' => 'RND-VLD001',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-09-20',
        'end_date' => '2026-09-22',
        'status' => RentalStatus::PendingPayment,
        'daily_rate_snapshot' => 1000000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3000000,
        'expires_at' => now()->addHours(20), // Still valid
    ]);

    $action = new ExpirePendingRentals;
    $count = $action->execute();

    expect($count)->toBe(1);
    expect($expiredRental->fresh()->status)->toBe(RentalStatus::Cancelled);
    expect($validRental->fresh()->status)->toBe(RentalStatus::PendingPayment);

    // Test Artisan Command
    Artisan::call('rentals:expire-pending');
    expect(Artisan::output())->toContain('selesai');

    // Test Webhook without token -> 401
    $responseNoAuth = $this->postJson('/cron/expire-pending');
    $responseNoAuth->assertStatus(401);

    // Test Webhook with token -> 200
    $token = config('rendara.cron_token');
    $responseAuth = $this->postJson('/cron/expire-pending?token='.$token);
    $responseAuth->assertStatus(200);
    $responseAuth->assertJsonPath('success', true);

    // Vercel Cron Jobs: Authorization: Bearer <CRON_SECRET>
    $this->withToken($token)->getJson('/cron/expire-pending')->assertOk();
    $this->withToken('salah')->getJson('/cron/expire-pending')->assertStatus(401);
});
