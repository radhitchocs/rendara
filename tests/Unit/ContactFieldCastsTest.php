<?php

use App\Casts\InstagramHandle;
use App\Casts\PlateNumber;
use App\Casts\WhatsappNumber;

test('whatsapp numbers become wa.me ready', function (?string $input, ?string $expected) {
    expect(WhatsappNumber::normalize($input))->toBe($expected);
})->with([
    'local with dashes' => ['0812-3456-7890', '6281234567890'],
    'plus 62 with spaces' => ['+62 812 3456 7890', '6281234567890'],
    'without leading zero' => ['812 3456 7890', '6281234567890'],
    'already normalized' => ['6281234567890', '6281234567890'],
    'empty' => ['', null],
    'null' => [null, null],
]);

test('instagram input becomes a bare username', function (?string $input, ?string $expected) {
    expect(InstagramHandle::normalize($input))->toBe($expected);
})->with([
    'with at' => ['@namarental', 'namarental'],
    'profile url' => ['https://www.instagram.com/nama.rental/?hl=id', 'nama.rental'],
    'url without scheme' => ['instagram.com/namarental', 'namarental'],
    'bare' => ['namarental', 'namarental'],
    'blank' => ['  ', null],
]);

test('plate numbers have one canonical spelling', function (string $input, string $expected) {
    expect(PlateNumber::normalize($input))->toBe($expected);
})->with([
    'lowercase without spaces' => ['b1234abc', 'B 1234 ABC'],
    'extra spaces' => ['  L  1234  xy ', 'L 1234 XY'],
    'no suffix' => ['l 123', 'L 123'],
    'already canonical' => ['W 1 A', 'W 1 A'],
    'special format kept, tidied' => ['cd  12 34', 'CD 12 34'],
]);
