<?php

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Enums\VehicleType;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Partner A
    $this->partnerA = Partner::factory()->create(['name' => 'Partner A']);
    $this->userPartnerA = User::factory()->partner($this->partnerA)->create(['email' => 'staff@partner-a.test']);

    // Partner B
    $this->partnerB = Partner::factory()->create(['name' => 'Partner B']);
    $this->userPartnerB = User::factory()->partner($this->partnerB)->create(['email' => 'staff@partner-b.test']);

    // Admin & Staff
    $this->admin = User::factory()->admin()->create();
    $this->staff = User::factory()->staff()->create();

    // Categories
    $this->categoryCar = VehicleCategory::factory()->create(['type' => VehicleType::Car]);

    // Partner A resources
    $this->vehicleA = Vehicle::factory()->create([
        'partner_id' => $this->partnerA->id,
        'category_id' => $this->categoryCar->id,
    ]);
    $this->driverA = Driver::factory()->create(['partner_id' => $this->partnerA->id]);

    $this->customerA = Customer::factory()->create();
    $this->rentalA = Rental::create([
        'booking_code' => 'RND-ISOL-A1',
        'customer_id' => $this->customerA->id,
        'vehicle_id' => $this->vehicleA->id,
        'driver_id' => $this->driverA->id,
        'start_date' => '2026-08-01',
        'end_date' => '2026-08-03',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => $this->vehicleA->daily_rate,
        'driver_fee_snapshot' => $this->driverA->daily_fee,
        'total_amount' => 1000000,
    ]);
    $this->paymentA = Payment::create([
        'rental_id' => $this->rentalA->id,
        'type' => PaymentType::Full,
        'amount' => 1000000,
        'method' => 'transfer',
        'sender_name' => 'Customer A',
        'status' => PaymentStatus::Pending,
    ]);
    $this->maintenanceA = Maintenance::create([
        'vehicle_id' => $this->vehicleA->id,
        'started_at' => '2026-08-10',
        'finished_at' => '2026-08-12',
        'description' => 'Ganti oli Partner A',
        'cost' => 350000,
    ]);

    // Partner B resources
    $this->vehicleB = Vehicle::factory()->create([
        'partner_id' => $this->partnerB->id,
        'category_id' => $this->categoryCar->id,
    ]);
    $this->driverB = Driver::factory()->create(['partner_id' => $this->partnerB->id]);

    $this->customerB = Customer::factory()->create();
    $this->rentalB = Rental::create([
        'booking_code' => 'RND-ISOL-B1',
        'customer_id' => $this->customerB->id,
        'vehicle_id' => $this->vehicleB->id,
        'start_date' => '2026-08-05',
        'end_date' => '2026-08-07',
        'status' => RentalStatus::Confirmed,
        'daily_rate_snapshot' => $this->vehicleB->daily_rate,
        'driver_fee_snapshot' => 0,
        'total_amount' => 800000,
    ]);
    $this->paymentB = Payment::create([
        'rental_id' => $this->rentalB->id,
        'type' => PaymentType::Full,
        'amount' => 800000,
        'method' => 'transfer',
        'sender_name' => 'Customer B',
        'status' => PaymentStatus::Pending,
    ]);
    $this->maintenanceB = Maintenance::create([
        'vehicle_id' => $this->vehicleB->id,
        'started_at' => '2026-08-15',
        'finished_at' => '2026-08-17',
        'description' => 'Servis berkala Partner B',
        'cost' => 500000,
    ]);
});

test('partner cannot manage partner profile entity itself', function () {
    // Only Admin can create, update, or delete partners
    expect($this->admin->can('create', Partner::class))->toBeTrue();
    expect($this->admin->can('update', $this->partnerA))->toBeTrue();
    expect($this->admin->can('delete', $this->partnerA))->toBeTrue();

    // Staff cannot create or delete partners
    expect($this->staff->can('create', Partner::class))->toBeFalse();
    expect($this->staff->can('delete', $this->partnerA))->toBeFalse();

    // Partner staff can only view their own partner profile
    expect($this->userPartnerA->can('view', $this->partnerA))->toBeTrue();
    expect($this->userPartnerA->can('view', $this->partnerB))->toBeFalse();
    expect($this->userPartnerA->can('update', $this->partnerA))->toBeFalse();
    expect($this->userPartnerA->can('delete', $this->partnerA))->toBeFalse();
});

test('vehicle isolation: partner can only view and update their own vehicles', function () {
    // Partner A on Vehicle A
    expect($this->userPartnerA->can('view', $this->vehicleA))->toBeTrue();
    expect($this->userPartnerA->can('update', $this->vehicleA))->toBeTrue();
    expect($this->userPartnerA->can('delete', $this->vehicleA))->toBeFalse(); // only admin can delete

    // Partner A on Vehicle B -> forbidden!
    expect($this->userPartnerA->can('view', $this->vehicleB))->toBeFalse();
    expect($this->userPartnerA->can('update', $this->vehicleB))->toBeFalse();
    expect($this->userPartnerA->can('delete', $this->vehicleB))->toBeFalse();

    // Admin & Staff can view any vehicle
    expect($this->admin->can('view', $this->vehicleB))->toBeTrue();
    expect($this->staff->can('view', $this->vehicleB))->toBeTrue();
    expect($this->admin->can('delete', $this->vehicleB))->toBeTrue();
    expect($this->staff->can('delete', $this->vehicleB))->toBeFalse();
});

test('driver isolation: partner can only view and update their own drivers', function () {
    // Partner A on Driver A
    expect($this->userPartnerA->can('view', $this->driverA))->toBeTrue();
    expect($this->userPartnerA->can('update', $this->driverA))->toBeTrue();
    expect($this->userPartnerA->can('delete', $this->driverA))->toBeFalse();

    // Partner A on Driver B -> forbidden!
    expect($this->userPartnerA->can('view', $this->driverB))->toBeFalse();
    expect($this->userPartnerA->can('update', $this->driverB))->toBeFalse();
    expect($this->userPartnerA->can('delete', $this->driverB))->toBeFalse();

    // Admin & Staff can view any driver
    expect($this->admin->can('view', $this->driverB))->toBeTrue();
    expect($this->staff->can('view', $this->driverB))->toBeTrue();
});

test('rental isolation: partner can only view and update rentals of their vehicles', function () {
    // Partner A on Rental A
    expect($this->userPartnerA->can('view', $this->rentalA))->toBeTrue();
    expect($this->userPartnerA->can('update', $this->rentalA))->toBeTrue();

    // Partner A on Rental B -> forbidden!
    expect($this->userPartnerA->can('view', $this->rentalB))->toBeFalse();
    expect($this->userPartnerA->can('update', $this->rentalB))->toBeFalse();

    // Admin & Staff can view and update any rental
    expect($this->admin->can('view', $this->rentalB))->toBeTrue();
    expect($this->staff->can('view', $this->rentalB))->toBeTrue();
    expect($this->staff->can('update', $this->rentalB))->toBeTrue();
});

test('payment isolation: partner can only view and verify payments for their rentals', function () {
    // Partner A on Payment A
    expect($this->userPartnerA->can('view', $this->paymentA))->toBeTrue();
    expect($this->userPartnerA->can('verify', $this->paymentA))->toBeTrue();

    // Partner A on Payment B -> forbidden!
    expect($this->userPartnerA->can('view', $this->paymentB))->toBeFalse();
    expect($this->userPartnerA->can('verify', $this->paymentB))->toBeFalse();

    // Admin & Staff can view and verify any payment
    expect($this->admin->can('verify', $this->paymentB))->toBeTrue();
    expect($this->staff->can('verify', $this->paymentB))->toBeTrue();
});

test('maintenance isolation: partner can only view and create maintenance for their vehicles', function () {
    // Partner A on Maintenance A
    expect($this->userPartnerA->can('view', $this->maintenanceA))->toBeTrue();
    expect($this->userPartnerA->can('update', $this->maintenanceA))->toBeTrue();

    // Partner A on Maintenance B -> forbidden!
    expect($this->userPartnerA->can('view', $this->maintenanceB))->toBeFalse();
    expect($this->userPartnerA->can('update', $this->maintenanceB))->toBeFalse();

    // Admin & Staff can view any maintenance
    expect($this->admin->can('view', $this->maintenanceB))->toBeTrue();
    expect($this->staff->can('view', $this->maintenanceB))->toBeTrue();
});

test('customer isolation: partner can only view customers who have rented their vehicles', function () {
    // Customer A has a rental with Partner A
    expect($this->userPartnerA->can('view', $this->customerA))->toBeTrue();

    // Customer B only rented with Partner B, so Partner A cannot view
    expect($this->userPartnerA->can('view', $this->customerB))->toBeFalse();

    // Partner B can view Customer B
    expect($this->userPartnerB->can('view', $this->customerB))->toBeTrue();

    // Admin & Staff can view any customer
    expect($this->admin->can('view', $this->customerA))->toBeTrue();
    expect($this->admin->can('view', $this->customerB))->toBeTrue();
    expect($this->staff->can('view', $this->customerA))->toBeTrue();
});
