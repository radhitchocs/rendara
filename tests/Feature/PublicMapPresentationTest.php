<?php

use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Partner;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->partner = Partner::factory()->create([
        'name' => 'Rendara Gubeng',
        'slug' => 'rendara-gubeng',
        'opening_hours' => [
            'senin' => ['open' => '08:00', 'close' => '20:00'],
            'selasa' => '07:00 - 21:00',
            'minggu' => null,
        ],
    ]);

    $this->mpv = VehicleCategory::factory()->create(['name' => 'MPV Keluarga', 'slug' => 'mpv-keluarga', 'type' => VehicleType::Car]);
    $this->matic = VehicleCategory::factory()->create(['name' => 'Motor Matic', 'slug' => 'motor-matic', 'type' => VehicleType::Motorcycle]);
    $this->unused = VehicleCategory::factory()->create(['name' => 'Sedan Eksekutif', 'slug' => 'sedan-eksekutif', 'type' => VehicleType::Car]);

    Vehicle::factory()->create([
        'partner_id' => $this->partner->id,
        'category_id' => $this->mpv->id,
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'daily_rate' => 350000,
        'status' => VehicleStatus::Available,
    ]);

    Vehicle::factory()->create([
        'partner_id' => $this->partner->id,
        'category_id' => $this->matic->id,
        'brand' => 'Honda',
        'model' => 'Vario 125',
        'daily_rate' => 90000,
        'status' => VehicleStatus::Available,
    ]);
});

test('vehicle category chip labels are short', function (string $name, string $label) {
    expect((new VehicleCategory(['name' => $name]))->chipLabel())->toBe($label);
})->with([
    ['MPV Keluarga', 'MPV'],
    ['City Car / Hatchback', 'City Car'],
    ['Motor Matic', 'Matic'],
    ['Bebek & Sport', 'Bebek'],
    ['Motor Trail & Touring', 'Trail'],
    ['SUV', 'SUV'],
]);

test('/peta/data exposes categories, fleet names and normalized opening hours', function () {
    $partner = collect($this->get(route('map.data'))->assertOk()->json())->firstWhere('slug', 'rendara-gubeng');

    expect($partner['pin_type'])->toBe('both')
        ->and(collect($partner['categories'])->pluck('label')->sort()->values()->all())->toBe(['MPV', 'Matic'])
        ->and($partner['fleet_names'])->toBe(['Honda Vario 125', 'Toyota Avanza'])
        ->and($partner['min_daily_rate'])->toEqual(90000)
        ->and($partner['opening_hours']['senin'])->toBe(['open' => '08:00', 'close' => '20:00', 'closed' => false, 'all_day' => false])
        ->and($partner['opening_hours']['selasa'])->toBe(['open' => '07:00', 'close' => '21:00', 'closed' => false, 'all_day' => false])
        ->and($partner['opening_hours']['minggu']['closed'])->toBeTrue()
        ->and($partner['cover_url'])->toEndWith('images/partner-placeholder.svg');
});

test('/peta renders map section with chips for categories in use only', function () {
    $this->get(route('map.index'))
        ->assertOk()
        ->assertSee('data-chip="all"', false)
        ->assertSee('data-chip="type:car"', false)
        ->assertSee('data-chip="cat:mpv-keluarga"', false)
        ->assertSee('data-chip="cat:motor-matic"', false)
        ->assertDontSee('data-chip="cat:sedan-eksekutif"', false)
        ->assertSee('Cari rental, cari mobil matic...');
});

test('landing shows hero, map section and partner pills without legacy navbar', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('jelajahi.')
        ->assertSee('id="map-section"', false)
        ->assertSee('Ada apa aja sih di sekitarku ?')
        ->assertSee('Rendara Gubeng')
        ->assertSee('Honda Vario 125, Toyota Avanza')
        ->assertSee(route('partners.show', 'rendara-gubeng'))
        ->assertDontSee('Sewa Sekarang');
});

test('placeholder images referenced by public pages exist', function () {
    foreach (['images/partner-placeholder.svg', 'images/car-placeholder.svg', 'images/rendara-mark.svg', 'favicon.svg'] as $path) {
        expect(file_exists(public_path($path)))->toBeTrue("Missing public/{$path}");
    }
});
