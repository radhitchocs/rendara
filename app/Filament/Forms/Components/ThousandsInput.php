<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\TextInput;
use Filament\Support\RawJs;

/**
 * Input bilangan bulat bertitik ribuan gaya Indonesia ("350.000").
 *
 * Input `type="number"` bawaan membaca "350.000" sebagai 350 (titik dianggap desimal), sehingga
 * nominal Rupiah tersimpan seribu kali lebih kecil tanpa peringatan. Komponen ini menampilkan
 * pemisah ribuan saat mengetik dan membuang titik sebelum validasi & penyimpanan.
 */
class ThousandsInput extends TextInput
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->type('text')
            ->inputMode('numeric')
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->stripCharacters('.')
            ->numeric()
            ->minValue(0)
            ->formatStateUsing(fn (mixed $state): mixed => is_numeric($state) ? (string) (int) round((float) $state) : $state);
    }

    public static function rupiah(string $name): static
    {
        return static::make($name)->prefix('Rp');
    }
}
