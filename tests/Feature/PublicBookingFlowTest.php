<?php

use App\Enums\RentalStatus;
use App\Enums\VehicleStatus;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Rental;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->category = VehicleCategory::factory()->create(['name' => 'MPV', 'slug' => 'mpv']);
    $this->vehicle = Vehicle::factory()->create([
        'category_id' => $this->category->id,
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'daily_rate' => 350000,
        'status' => VehicleStatus::Available,
    ]);
});

test('landing page returns 200 and displays brand and featured vehicles', function () {
    $response = $this->get(route('home'));

    $response->assertStatus(200);
    $response->assertSee('RENDARA');
    $response->assertSee('Toyota Avanza');
});

test('vehicle catalog displays vehicles and supports category and date filtering', function () {
    $response = $this->get(route('vehicles.index'));
    $response->assertStatus(200);
    $response->assertSee('Toyota Avanza');

    // Test with date filter using fn_available_vehicles
    $startDate = now()->addDays(5)->toDateString();
    $endDate = now()->addDays(7)->toDateString();

    $filterResponse = $this->get(route('vehicles.index', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'category' => $this->category->id,
    ]));

    $filterResponse->assertStatus(200);
    $filterResponse->assertSee('Toyota Avanza');
});

test('vehicle detail page displays specifications and booking button', function () {
    $response = $this->get(route('vehicles.show', $this->vehicle));

    $response->assertStatus(200);
    $response->assertSee('Toyota Avanza');
    $response->assertSee('350.000');
    $response->assertSee('Lanjutkan Pemesanan');
});

test('booking create page renders vehicle choices and customer form', function () {
    $response = $this->get(route('booking.create', ['vehicle_id' => $this->vehicle->id]));

    $response->assertStatus(200);
    $response->assertSee('Formulir Pemesanan');
    $response->assertSee('Toyota Avanza');
});

test('guest can create a booking and is redirected to payment instructions', function () {
    $driver = Driver::factory()->create([
        'partner_id' => $this->vehicle->partner_id,
        'daily_fee' => 150000,
        'is_active' => true,
    ]);

    $bookingData = [
        'vehicle_id' => $this->vehicle->id,
        'driver_id' => $driver->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(12)->toDateString(), // 3 days
        'name' => 'Ahmad Dahlan',
        'phone' => '081234567890',
        'email' => 'ahmad@example.com',
        'nik' => '3171011234567890',
        'address' => 'Jl. Sudirman No. 45 Jakarta Pusat',
        'notes' => 'Tolong sediakan air mineral',
    ];

    $response = $this->post(route('booking.store'), $bookingData);

    $rental = Rental::where('vehicle_id', $this->vehicle->id)->first();
    expect($rental)->not->toBeNull();
    expect($rental->status)->toBe(RentalStatus::PendingPayment);

    $response->assertRedirect(route('booking.payment', $rental->booking_code));
    $response->assertSessionHas('success');
});

test('booking request is rejected if honeypot is filled by bot', function () {
    $bookingData = [
        'vehicle_id' => $this->vehicle->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(12)->toDateString(),
        'name' => 'Spam Bot',
        'phone' => '081299998888',
        'nik' => '3171019999999999',
        'driver_license_no' => 'SIM-BOT',
        'address' => 'Bot Address',
        'website_url_hp' => 'http://spamsite.com',
    ];

    $response = $this->from(route('booking.create'))->post(route('booking.store'), $bookingData);

    $response->assertRedirect(route('booking.create'));
    $response->assertSessionHas('error');
    expect(Rental::count())->toBe(0);
});

test('overlapping booking returns user-friendly error message in Indonesian', function () {
    // Existing confirmed booking
    $customer = Customer::factory()->create(['nik' => '3171010000000001']);
    Rental::create([
        'booking_code' => 'RND-TEST01',
        'customer_id' => $customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(15)->toDateString(),
        'status' => RentalStatus::Confirmed->value,
        'daily_rate_snapshot' => $this->vehicle->daily_rate,
        'driver_fee_snapshot' => 0,
        'total_amount' => 6 * $this->vehicle->daily_rate,
        'expires_at' => now()->addHours(24),
    ]);

    // Try to book overlapping date (12 to 14)
    $bookingData = [
        'vehicle_id' => $this->vehicle->id,
        'start_date' => now()->addDays(12)->toDateString(),
        'end_date' => now()->addDays(14)->toDateString(),
        'name' => 'Budi Santoso',
        'phone' => '081211112222',
        'nik' => '3171010000000002',
        'driver_license_no' => 'SIM-998877',
        'address' => 'Jl. Thamrin No. 12',
    ];

    $response = $this->from(route('booking.create'))->post(route('booking.store'), $bookingData);

    $response->assertRedirect(route('booking.create'));
    $response->assertSessionHas('error');
    $errorMessage = session('error');
    expect($errorMessage)->toContain('telah terisi untuk tanggal tersebut');
});

test('payment page displays bank instructions and accepts proof upload', function () {
    Storage::fake('public');

    $customer = Customer::factory()->create(['phone' => '081234567890']);
    $rental = Rental::create([
        'booking_code' => 'RND-PAY001',
        'customer_id' => $customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => now()->addDays(10)->toDateString(),
        'end_date' => now()->addDays(12)->toDateString(),
        'status' => RentalStatus::PendingPayment->value,
        'daily_rate_snapshot' => $this->vehicle->daily_rate,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3 * $this->vehicle->daily_rate,
        'expires_at' => now()->addHours(24),
    ]);

    // Check payment page
    $response = $this->get(route('booking.payment', $rental->booking_code));
    $response->assertStatus(200);
    $response->assertSee('RND-PAY001');
    $response->assertSee($rental->vehicle->partner->bank_name);
    $response->assertSee($rental->vehicle->partner->bank_account_no);

    // Upload proof
    $file = UploadedFile::fake()->image('bukti_transfer.jpg', 600, 600);

    $uploadResponse = $this->post(route('booking.upload-proof', $rental->booking_code), [
        'sender_name' => 'Ahmad Dahlan',
        'amount' => $rental->total_amount,
        'proof_file' => $file,
    ]);

    $uploadResponse->assertRedirect(route('booking.payment', $rental->booking_code));
    $uploadResponse->assertSessionHas('success');

    $rental->refresh();
    expect($rental->status)->toBe(RentalStatus::AwaitingVerification);
    expect($rental->payments()->count())->toBe(1);
});

test('check booking status finds booking by code and phone', function () {
    $customer = Customer::factory()->create(['phone' => '081234567890']);
    $rental = Rental::create([
        'booking_code' => 'RND-TRACK1',
        'customer_id' => $customer->id,
        'vehicle_id' => $this->vehicle->id,
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addDays(7)->toDateString(),
        'status' => RentalStatus::Confirmed->value,
        'daily_rate_snapshot' => $this->vehicle->daily_rate,
        'driver_fee_snapshot' => 0,
        'total_amount' => 3 * $this->vehicle->daily_rate,
        'expires_at' => now()->addHours(24),
    ]);

    // Check status with valid code & phone
    $response = $this->post(route('booking.status.check'), [
        'booking_code' => 'RND-TRACK1',
        'phone' => '081234567890',
    ]);

    $response->assertStatus(200);
    $response->assertSee('RND-TRACK1');
    $response->assertSee('Terkonfirmasi');
    $response->assertSee('Toyota Avanza');

    // Check status with mismatched phone
    $invalidResponse = $this->post(route('booking.status.check'), [
        'booking_code' => 'RND-TRACK1',
        'phone' => '089999999999',
    ]);

    $invalidResponse->assertStatus(200);
    $invalidResponse->assertSee('Pesanan Tidak Ditemukan');
});
