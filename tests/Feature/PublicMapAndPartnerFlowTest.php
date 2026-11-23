<?php

use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Partner;
use App\Models\Rental;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Partner 1: Rungkut (Mobil only)
    $this->partnerRungkut = Partner::factory()->create([
        'name' => 'Rendara Rungkut Mandiri',
        'slug' => 'rendara-rungkut-mandiri',
        'address' => 'Jl. Raya Rungkut Madya No. 45, Rungkut, Surabaya',
        'latitude' => -7.319520,
        'longitude' => 112.782350,
        'is_active' => true,
        'bank_name' => 'Bank Mandiri',
        'bank_account_no' => '1420011223344',
        'bank_account_holder' => 'Rendara Rungkut',
    ]);

    // Partner 2: MERR (Motor only)
    $this->partnerMerr = Partner::factory()->create([
        'name' => 'Rendara MERR Sukolilo',
        'slug' => 'rendara-merr-sukolilo',
        'address' => 'Jl. Dr. Ir. H. Soekarno No. 88, Sukolilo, Surabaya',
        'latitude' => -7.295100,
        'longitude' => 112.784500,
        'is_active' => true,
        'bank_name' => 'BCA',
        'bank_account_no' => '8830112233',
        'bank_account_holder' => 'Rendara MERR',
    ]);

    // Partner 3: Inactive partner
    $this->partnerInactive = Partner::factory()->create([
        'name' => 'Partner Inactive',
        'slug' => 'partner-inactive',
        'is_active' => false,
    ]);

    // Categories
    $this->categoryCar = VehicleCategory::factory()->create([
        'name' => 'MPV Test',
        'slug' => 'mpv-test',
        'type' => VehicleType::Car,
    ]);

    $this->categoryMotor = VehicleCategory::factory()->create([
        'name' => 'Matic Test',
        'slug' => 'matic-test',
        'type' => VehicleType::Motorcycle,
    ]);

    // Vehicles
    $this->carRungkut = Vehicle::factory()->create([
        'partner_id' => $this->partnerRungkut->id,
        'category_id' => $this->categoryCar->id,
        'brand' => 'Toyota',
        'model' => 'Avanza G',
        'daily_rate' => 400000,
        'status' => VehicleStatus::Available,
    ]);

    $this->motorMerr = Vehicle::factory()->create([
        'partner_id' => $this->partnerMerr->id,
        'category_id' => $this->categoryMotor->id,
        'brand' => 'Honda',
        'model' => 'PCX 160',
        'daily_rate' => 150000,
        'status' => VehicleStatus::Available,
    ]);
});

test('/peta page returns 200 and renders interactive map container', function () {
    $response = $this->get(route('map.index'));

    $response->assertStatus(200);
    $response->assertSee('Peta Mitra Rental');
    $response->assertSee('id="map"', false);
});

test('/peta/data returns active partners and excludes inactive partners', function () {
    $response = $this->get(route('map.data'));

    $response->assertStatus(200);
    $data = $response->json();

    expect(count($data))->toBe(2);
    $partnerNames = collect($data)->pluck('name')->all();
    expect($partnerNames)->toContain('Rendara Rungkut Mandiri');
    expect($partnerNames)->toContain('Rendara MERR Sukolilo');
    expect($partnerNames)->not->toContain('Partner Inactive');
});

test('/peta/data filters by vehicle type car and motorcycle', function () {
    // Filter type = car
    $carRes = $this->get(route('map.data', ['type' => 'car']));
    $carRes->assertStatus(200);
    $carData = $carRes->json();

    expect(count($carData))->toBe(1);
    expect($carData[0]['name'])->toBe('Rendara Rungkut Mandiri');
    expect($carData[0]['pin_type'])->toBe('car');

    // Filter type = motorcycle
    $motoRes = $this->get(route('map.data', ['type' => 'motorcycle']));
    $motoRes->assertStatus(200);
    $motoData = $motoRes->json();

    expect(count($motoData))->toBe(1);
    expect($motoData[0]['name'])->toBe('Rendara MERR Sukolilo');
    expect($motoData[0]['pin_type'])->toBe('motorcycle');
});

test('/peta/data searches by keyword in name or address', function () {
    $searchRes = $this->get(route('map.data', ['q' => 'Rungkut']));
    $searchRes->assertStatus(200);
    $searchData = $searchRes->json();

    expect(count($searchData))->toBe(1);
    expect($searchData[0]['name'])->toBe('Rendara Rungkut Mandiri');
});

test('/peta/data calculates distance using fn_partners_nearby when near param is provided', function () {
    // Rungkut coordinates
    $nearParam = '-7.319520,112.782350';

    $response = $this->get(route('map.data', ['near' => $nearParam, 'radius' => 20]));
    $response->assertStatus(200);
    $data = $response->json();

    expect(count($data))->toBe(2);
    // Closest partner should be Rungkut (distance ~ 0 km)
    expect($data[0]['name'])->toBe('Rendara Rungkut Mandiri');
    expect((float) $data[0]['distance_km'])->toBeLessThan(0.1);
    // Next is MERR with positive distance
    expect((float) $data[1]['distance_km'])->toBeGreaterThan(1.0);
});

test('/mitra/{slug} displays partner profile and fleet', function () {
    $response = $this->get(route('partners.show', $this->partnerRungkut->slug));

    $response->assertStatus(200);
    $response->assertSee('Rendara Rungkut Mandiri');
    $response->assertSee('Bank Mandiri');
    $response->assertSee('1420011223344');
    $response->assertSee('Toyota Avanza G');
});

test('guest can book a motorcycle without driver and without SIM requirement', function () {
    $bookingData = [
        'vehicle_id' => $this->motorMerr->id,
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addDays(7)->toDateString(), // 3 days
        'name' => 'Siti Nurhaliza',
        'phone' => '081298765432',
        'nik' => '3578012345678901',
        'address' => 'Jl. Manyar Kertoarjo No. 12 Surabaya',
        'driver_license_no' => null, // SIM not required for motorcycle!
    ];

    $response = $this->post(route('booking.store'), $bookingData);

    $rental = Rental::where('vehicle_id', $this->motorMerr->id)->first();
    expect($rental)->not->toBeNull();
    expect($rental->status)->toBe(RentalStatus::PendingPayment);
    // 150,000 * 3 = 450,000
    expect((float) $rental->total_amount)->toBe(450000.0);

    // Redirected to payment instructions
    $response->assertRedirect(route('booking.payment', $rental->booking_code));

    // Follow redirect to payment page
    $paymentPage = $this->get(route('booking.payment', $rental->booking_code));
    $paymentPage->assertStatus(200);
    // Payment page shows MERR partner bank details!
    $paymentPage->assertSee('BCA');
    $paymentPage->assertSee('8830112233');
    $paymentPage->assertSee('Rendara MERR');
});
