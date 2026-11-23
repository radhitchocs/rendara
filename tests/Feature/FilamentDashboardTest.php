<?php

use App\Actions\CancelRental;
use App\Actions\RejectPayment;
use App\Actions\ReturnRental;
use App\Actions\StartRental;
use App\Actions\VerifyPayment;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\VehicleStatus;
use App\Filament\Resources\PartnerResource;
use App\Filament\Resources\PaymentResource;
use App\Filament\Resources\RentalResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\VehicleResource;
use App\Models\Customer;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::create([
        'name' => 'Super Admin',
        'email' => 'admin@rendara.test',
        'password' => 'secret',
        'role' => Role::Admin,
    ]);

    $this->staff = User::create([
        'name' => 'Operational Staff',
        'email' => 'staff@rendara.test',
        'password' => 'secret',
        'role' => Role::Staff,
    ]);

    $this->partner = Partner::factory()->create([
        'name' => 'Mitra Alfa Rent',
    ]);

    $this->partnerUser = User::factory()->partner($this->partner)->create([
        'name' => 'Staff Mitra Alfa',
        'email' => 'partner.alfa@rendara.test',
    ]);

    $this->category = VehicleCategory::create([
        'name' => 'MPV Test',
        'slug' => 'mpv-test',
    ]);

    $this->vehicle = Vehicle::create([
        'partner_id' => $this->partner->id,
        'category_id' => $this->category->id,
        'plate_number' => 'B 1234 FLM',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'year' => 2023,
        'transmission' => 'automatic',
        'seats' => 7,
        'fuel_type' => 'Bensin',
        'daily_rate' => 450000,
        'status' => VehicleStatus::Available,
    ]);

    $this->customer = Customer::create([
        'name' => 'Budi Sudarsono',
        'phone' => '08123456789',
        'nik' => '3171012345678999',
        'address' => 'Jakarta Barat',
    ]);
});

test('unauthenticated visitors are redirected to admin login', function () {
    $response = $this->get('/admin');
    $response->assertRedirect('/admin/login');
});

test('admin can access dashboard and all resources including users and partners', function () {
    $this->actingAs($this->admin);

    $this->get('/admin')->assertSuccessful();
    $this->get(VehicleResource::getUrl('index'))->assertSuccessful();
    $this->get(RentalResource::getUrl('index'))->assertSuccessful();
    $this->get(PaymentResource::getUrl('index'))->assertSuccessful();
    $this->get(UserResource::getUrl('index'))->assertSuccessful();
    $this->get(PartnerResource::getUrl('index'))->assertSuccessful();
});

test('staff can access operational resources but is forbidden from user and partner management', function () {
    $this->actingAs($this->staff);

    $this->get('/admin')->assertSuccessful();
    $this->get(VehicleResource::getUrl('index'))->assertSuccessful();
    $this->get(RentalResource::getUrl('index'))->assertSuccessful();
    $this->get(PaymentResource::getUrl('index'))->assertSuccessful();

    // Staff cannot access UserResource per UserPolicy and PartnerResource per PartnerPolicy
    $this->get(UserResource::getUrl('index'))->assertForbidden();
    $this->get(PartnerResource::getUrl('index'))->assertForbidden();
});

test('partner staff can access operational resources but is forbidden from user and partner management', function () {
    $this->actingAs($this->partnerUser);

    $this->get('/admin')->assertSuccessful();
    $this->get(VehicleResource::getUrl('index'))->assertSuccessful();
    $this->get(RentalResource::getUrl('index'))->assertSuccessful();
    $this->get(PaymentResource::getUrl('index'))->assertSuccessful();

    $this->get(UserResource::getUrl('index'))->assertForbidden();
    $this->get(PartnerResource::getUrl('index'))->assertForbidden();
});

test('resource eloquent query scopes records to authenticated partner', function () {
    $otherPartner = Partner::factory()->create(['name' => 'Mitra Beta']);
    $otherVehicle = Vehicle::factory()->create(['partner_id' => $otherPartner->id]);

    // When logged in as partnerUser (Mitra Alfa)
    $this->actingAs($this->partnerUser);

    $vehicles = VehicleResource::getEloquentQuery()->pluck('id')->all();
    expect($vehicles)->toContain($this->vehicle->id);
    expect($vehicles)->not->toContain($otherVehicle->id);

    // When logged in as Admin, can see both
    $this->actingAs($this->admin);
    $adminVehicles = VehicleResource::getEloquentQuery()->pluck('id')->all();
    expect($adminVehicles)->toContain($this->vehicle->id);
    expect($adminVehicles)->toContain($otherVehicle->id);
});

test('start rental action transitions status and syncs vehicle to rented', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-FIL001',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-03',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 450000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1350000,
    ]);

    app(StartRental::class)->execute($rental, 15000, 'Kondisi serah terima oke');

    expect($rental->fresh()->status)->toBe(RentalStatus::Active);
    expect($rental->fresh()->odometer_start)->toBe(15000);
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Rented);
});

test('return rental action transitions status and syncs vehicle to available', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-FIL002',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-10-05',
        'end_date' => '2026-10-07',
        'status' => RentalStatus::Active,
        'daily_rate_snapshot' => 450000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1350000,
        'odometer_start' => 15000,
    ]);

    app(ReturnRental::class)->execute($rental, 15300);

    expect($rental->fresh()->status)->toBe(RentalStatus::Completed);
    expect($rental->fresh()->odometer_end)->toBe(15300);
    expect($this->vehicle->fresh()->status)->toBe(VehicleStatus::Available);
});

test('cancel rental action transitions status and frees slots', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-FIL003',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-10-10',
        'end_date' => '2026-10-12',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => 450000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1350000,
    ]);

    app(CancelRental::class)->execute($rental, 'Permintaan pelanggan');

    expect($rental->fresh()->status)->toBe(RentalStatus::Cancelled);
});

test('verify payment action confirms rental and sets verifier', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-FIL004',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-10-15',
        'end_date' => '2026-10-17',
        'status' => RentalStatus::AwaitingVerification,
        'daily_rate_snapshot' => 450000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1350000,
    ]);

    $payment = Payment::create([
        'rental_id' => $rental->id,
        'type' => PaymentType::Full,
        'amount' => 1350000,
        'method' => 'transfer',
        'sender_name' => 'Budi Sudarsono',
        'status' => PaymentStatus::Pending,
    ]);

    app(VerifyPayment::class)->execute($payment, $this->staff);

    expect($payment->fresh()->status)->toBe(PaymentStatus::Verified);
    expect($payment->fresh()->verified_by)->toBe($this->staff->id);
    expect($rental->fresh()->status)->toBe(RentalStatus::Confirmed);
});

test('reject payment action reverts rental to pending_payment', function () {
    $rental = Rental::create([
        'booking_code' => 'RND-FIL005',
        'customer_id' => $this->customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => '2026-10-20',
        'end_date' => '2026-10-22',
        'status' => RentalStatus::AwaitingVerification,
        'daily_rate_snapshot' => 450000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 1350000,
    ]);

    $payment = Payment::create([
        'rental_id' => $rental->id,
        'type' => PaymentType::Full,
        'amount' => 1350000,
        'method' => 'transfer',
        'sender_name' => 'Budi Sudarsono',
        'status' => PaymentStatus::Pending,
    ]);

    app(RejectPayment::class)->execute($payment, $this->admin, 'Struk transfer palsu');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Rejected);
    expect($payment->fresh()->rejection_note)->toBe('Struk transfer palsu');
    expect($rental->fresh()->status)->toBe(RentalStatus::PendingPayment);
});
