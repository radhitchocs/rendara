<?php

use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Filament\Resources\PartnerResource\Pages\EditPartner;
use App\Filament\Resources\VehicleCategoryResource\Pages\CreateVehicleCategory;
use App\Filament\Resources\VehicleResource\Pages\CreateVehicle;
use App\Models\Customer;
use App\Models\Partner;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->partner = Partner::factory()->create();
    $this->category = VehicleCategory::factory()->create(['type' => VehicleType::Car, 'slug' => 'mpv']);
});

function vehicleFormData(array $overrides = []): array
{
    return array_merge([
        'partner_id' => test()->partner->id,
        'category_id' => test()->category->id,
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'plate_number' => 'b1234abc',
        'year' => 2022,
        'transmission' => 'manual',
        'seats' => 7,
        'fuel_type' => 'Bensin',
        'daily_rate' => '350.000',
        'status' => VehicleStatus::Available->value,
    ], $overrides);
}

test('admin rupiah input with thousand separators keeps the full amount', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));

    Livewire::test(CreateVehicle::class)
        ->fillForm(vehicleFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    $vehicle = Vehicle::firstWhere('brand', 'Toyota');

    expect((float) $vehicle->daily_rate)->toBe(350000.0)
        ->and($vehicle->plate_number)->toBe('B 1234 ABC');
});

test('plate numbers differing only in case or spacing are rejected as duplicates', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));
    Vehicle::factory()->create(['partner_id' => $this->partner->id, 'plate_number' => 'B 1234 ABC']);

    Livewire::test(CreateVehicle::class)
        ->fillForm(vehicleFormData(['plate_number' => 'b1234abc']))
        ->call('create')
        ->assertHasFormErrors(['plate_number' => 'unique']);
});

test('partner whatsapp and instagram are stored link-ready', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));

    Livewire::test(EditPartner::class, ['record' => $this->partner->getRouteKey()])
        ->fillForm([
            'whatsapp' => '0812-3456-7890',
            'instagram' => 'https://www.instagram.com/nama.rental/?hl=id',
            'slug' => 'Rental Gubeng Baru',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $stored = DB::table('partners')->where('id', $this->partner->id)->first(['whatsapp', 'instagram', 'slug']);

    expect($stored->whatsapp)->toBe('6281234567890')
        ->and($stored->instagram)->toBe('nama.rental')
        ->and($stored->slug)->toBe('rental-gubeng-baru');
});

test('partner form rejects whatsapp numbers that cannot become a wa.me link', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));

    Livewire::test(EditPartner::class, ['record' => $this->partner->getRouteKey()])
        ->fillForm(['whatsapp' => '12345'])
        ->call('save')
        ->assertHasFormErrors(['whatsapp' => 'regex']);
});

test('category slug is tidied and unique per vehicle type', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));

    Livewire::test(CreateVehicleCategory::class)
        ->fillForm(['name' => 'MPV Lain', 'type' => VehicleType::Car->value, 'slug' => 'MPV'])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    Livewire::test(CreateVehicleCategory::class)
        ->fillForm(['name' => 'Matic', 'type' => VehicleType::Motorcycle->value, 'slug' => 'Motor Matic'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(VehicleCategory::where('slug', 'motor-matic')->exists())->toBeTrue();
});

test('public payment amount written with thousand separators is stored in full', function (string $typed) {
    Storage::fake('public');
    $vehicle = Vehicle::factory()->create(['partner_id' => $this->partner->id, 'daily_rate' => 350000]);
    $rental = Rental::create([
        'booking_code' => 'RND-AMOUNT01',
        'customer_id' => Customer::factory()->create()->id,
        'vehicle_id' => $vehicle->id,
        'start_date' => now()->addDays(3)->toDateString(),
        'end_date' => now()->addDays(3)->toDateString(),
        'status' => RentalStatus::PendingPayment->value,
        'daily_rate_snapshot' => 350000,
        'driver_fee_snapshot' => 0,
        'total_amount' => 350000,
        'expires_at' => now()->addHours(24),
    ]);

    $this->post(route('booking.upload-proof', $rental->booking_code), [
        'sender_name' => 'Ahmad',
        'amount' => $typed,
        'proof_file' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertSessionHasNoErrors();

    expect((float) $rental->payments()->first()->amount)->toBe(350000.0);
})->with(['350.000', 'Rp 350.000,00', '350000', '350000.00']);

test('public booking accepts NIK and phone with spaces but rejects letters', function () {
    $vehicle = Vehicle::factory()->create(['partner_id' => $this->partner->id, 'category_id' => VehicleCategory::factory()->create(['type' => VehicleType::Motorcycle])->id]);
    $booking = [
        'vehicle_id' => $vehicle->id,
        'start_date' => now()->addDays(5)->toDateString(),
        'end_date' => now()->addDays(6)->toDateString(),
        'name' => 'Ahmad Dahlan',
        'phone' => '0812-3456 7890',
        'nik' => '3578 0101 2345 6789',
        'address' => 'Jl. Sudirman 45',
    ];

    $this->post(route('booking.store'), $booking)->assertSessionHasNoErrors();

    expect(Customer::firstWhere('nik', '3578010123456789')?->phone)->toBe('081234567890');

    $this->from(route('booking.create'))
        ->post(route('booking.store'), array_merge($booking, ['nik' => '3578ABCD23456789']))
        ->assertSessionHasErrors(['nik' => 'NIK harus berupa 16 digit angka.']);
});
