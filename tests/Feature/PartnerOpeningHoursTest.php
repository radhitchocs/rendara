<?php

use App\Enums\Role;
use App\Filament\Resources\PartnerResource\Pages\EditPartner;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->partner = Partner::factory()->create(['slug' => 'permata-transindo']);

    // Data dari form bebas lama, ditulis mentah tanpa melewati cast
    DB::table('partners')->where('id', $this->partner->id)->update([
        'opening_hours' => json_encode(['Senin' => '24 jam', 'Selasa' => '08.00 - 20.00', 'Rabu' => 'Tutup']),
    ]);
});

test('legacy free-form hours are shown as open on the map', function () {
    $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 7)->setTime(23, 0)); // Senin

    $partner = collect($this->get(route('map.data'))->assertOk()->json())->firstWhere('slug', 'permata-transindo');

    expect($partner['is_open_now'])->toBeTrue()
        ->and($partner['today_hours'])->toBe('Buka 24 jam')
        ->and($partner['opening_hours']['senin'])->toBe(['open' => '00:00', 'close' => '24:00', 'closed' => false, 'all_day' => true])
        ->and($partner['opening_hours']['selasa'])->toBe(['open' => '08:00', 'close' => '20:00', 'closed' => false, 'all_day' => false])
        ->and($partner['opening_hours']['rabu']['closed'])->toBeTrue();
});

test('admin form loads legacy hours as modes and saves the standard shape', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));

    Livewire::test(EditPartner::class, ['record' => $this->partner->getRouteKey()])
        ->assertFormSet([
            'opening_hours.senin.mode' => 'all_day',
            'opening_hours.selasa.mode' => 'hours',
            'opening_hours.selasa.open' => '08:00',
            'opening_hours.rabu.mode' => 'closed',
        ])
        ->fillForm([
            'opening_hours.senin.mode' => 'hours',
            'opening_hours.senin.open' => '20:00',
            'opening_hours.senin.close' => '02:00',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $stored = json_decode(DB::table('partners')->where('id', $this->partner->id)->value('opening_hours'), true);

    expect($stored)->toHaveCount(7)->toHaveKeys(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'])
        ->and($stored['senin'])->toBe(['open' => '20:00', 'close' => '02:00', 'closed' => false, 'all_day' => false])
        ->and($stored['selasa'])->toBe(['open' => '08:00', 'close' => '20:00', 'closed' => false, 'all_day' => false])
        ->and($stored['rabu']['closed'])->toBeTrue();
});

test('admin form rejects identical opening and closing times', function () {
    $this->actingAs(User::factory()->create(['role' => Role::Admin]));

    Livewire::test(EditPartner::class, ['record' => $this->partner->getRouteKey()])
        ->fillForm([
            'opening_hours.selasa.open' => '08:00',
            'opening_hours.selasa.close' => '08:00',
        ])
        ->call('save')
        ->assertHasFormErrors(['opening_hours.selasa.close' => 'different']);
});

test('migration rewrites stored legacy hours into the standard shape', function () {
    $migration = require database_path('migrations/2026_12_06_155702_normalize_partner_opening_hours.php');
    $migration->up();

    $stored = json_decode(DB::table('partners')->where('id', $this->partner->id)->value('opening_hours'), true);

    expect($stored['senin']['all_day'])->toBeTrue()
        ->and($stored['selasa'])->toBe(['open' => '08:00', 'close' => '20:00', 'closed' => false, 'all_day' => false])
        ->and($stored)->not->toHaveKey('Senin');
});
