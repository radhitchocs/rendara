<?php

use App\Casts\OpeningHours;
use Carbon\Carbon;

$closed = ['open' => null, 'close' => null, 'closed' => true, 'all_day' => false];
$allDay = ['open' => '00:00', 'close' => '24:00', 'closed' => false, 'all_day' => true];
$hours = fn (string $open, string $close) => ['open' => $open, 'close' => $close, 'closed' => false, 'all_day' => false];

test('free-form admin input is read into the standard shape', function (array $input, array $expectedMonday) {
    $normalized = OpeningHours::normalize($input);

    expect(array_keys($normalized))->toBe(OpeningHours::DAYS)
        ->and($normalized['senin'])->toBe($expectedMonday);
})->with([
    'capitalised day, 24 jam' => [['Senin' => '24 jam'], $allDay],
    'nonstop' => [['senin' => 'Buka nonstop'], $allDay],
    'capitalised day, range' => [['Senin' => '08:00 - 20:00'], $hours('08:00', '20:00')],
    'dot separator' => [['senin' => '08.00 - 20.00'], $hours('08:00', '20:00')],
    'single digit hour, no spaces' => [['senin' => '8:00-20:00'], $hours('08:00', '20:00')],
    'en dash' => [['senin' => '08:00 – 20:00'], $hours('08:00', '20:00')],
    's/d' => [['senin' => '07.30 s/d 21.00'], $hours('07:30', '21:00')],
    'seconds' => [['senin' => '08:00:00 - 20:00:00'], $hours('08:00', '20:00')],
    'overnight' => [['senin' => '20:00 - 02:00'], $hours('20:00', '02:00')],
    'midnight to midnight' => [['senin' => '00:00 - 24:00'], $allDay],
    'tutup' => [['Senin' => 'Tutup'], $closed],
    'unreadable text' => [['senin' => 'pagi sampai sore'], $closed],
    'invalid hour' => [['senin' => '25:00 - 20:00'], $closed],
    'abbreviated day' => [['Sen' => '08:00 - 17:00'], $hours('08:00', '17:00')],
    'legacy open/close array' => [['senin' => ['open' => '08:00', 'close' => '21:00']], $hours('08:00', '21:00')],
    'form state hours' => [['senin' => ['mode' => 'hours', 'open' => '08:00:00', 'close' => '20:00:00']], $hours('08:00', '20:00')],
    'form state all day' => [['senin' => ['mode' => 'all_day', 'open' => null, 'close' => null]], $allDay],
    'form state closed' => [['senin' => ['mode' => 'closed', 'open' => '08:00', 'close' => '20:00']], $closed],
    'missing day' => [['selasa' => '08:00 - 20:00'], $closed],
]);

test('jum\'at and json strings are understood', function () {
    $normalized = OpeningHours::normalize(json_encode(["Jum'at" => '24 jam']));

    expect($normalized['jumat']['all_day'])->toBeTrue();
});

test('open status follows WIB, closing time is exclusive and overnight hours carry into the next day', function (string $at, bool $expected) {
    $week = OpeningHours::normalize([
        'senin' => '20:00 - 02:00',
        'selasa' => '08:00 - 17:00',
        'rabu' => '24 jam',
        'kamis' => 'Tutup',
    ]);

    expect(OpeningHours::isOpenAt($week, Carbon::parse($at, 'Asia/Jakarta')))->toBe($expected);
})->with([
    'monday before opening' => ['2026-12-07 19:59', false],
    'monday after opening' => ['2026-12-07 23:30', true],
    'tuesday early morning from monday' => ['2026-12-08 01:59', true],
    'tuesday after overnight close' => ['2026-12-08 02:00', false],
    'tuesday in hours' => ['2026-12-08 16:59', true],
    'tuesday at closing time' => ['2026-12-08 17:00', false],
    'wednesday all day' => ['2026-12-09 03:00', true],
    'thursday closed' => ['2026-12-10 12:00', false],
]);

test('open status converts other timezones to WIB', function () {
    $week = OpeningHours::normalize(['senin' => '08:00 - 17:00']);

    // 02:00 UTC = 09:00 WIB
    expect(OpeningHours::isOpenAt($week, Carbon::parse('2026-12-07 02:00', 'UTC')))->toBeTrue();
});

test('form state maps each day to a mode', function () {
    $state = OpeningHours::toFormState(['senin' => '24 jam', 'selasa' => '08:00 - 20:00']);

    expect($state['senin'])->toBe(['mode' => 'all_day', 'open' => null, 'close' => null])
        ->and($state['selasa'])->toBe(['mode' => 'hours', 'open' => '08:00', 'close' => '20:00'])
        ->and($state['rabu'])->toBe(['mode' => 'closed', 'open' => null, 'close' => null]);
});
