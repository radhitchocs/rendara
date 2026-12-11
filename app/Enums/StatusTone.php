<?php

namespace App\Enums;

use Filament\Support\Colors\Color;

/**
 * Palet warna status — satu sumber untuk denah, badge situs, dan badge Filament.
 * Nilainya disuntikkan sebagai variabel CSS (--tone-{nama}-fill/edge/text) di layout situs
 * dan panel, lalu didaftarkan sebagai warna Filament "st-{nama}".
 */
enum StatusTone: string
{
    case Tersedia = 'tersedia';
    case Kuliah = 'kuliah';
    case Dipinjam = 'dipinjam';
    case Menunggu = 'menunggu';
    case Perawatan = 'perawatan';
    case TidakBisa = 'tidak_bisa';
    case Disetujui = 'disetujui';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';

    /**
     * @return array{fill: string, edge: string, text: string}
     */
    public function colors(): array
    {
        return match ($this) {
            self::Tersedia, self::Selesai => ['fill' => '#ffffff', 'edge' => '#15803d', 'text' => '#14532d'],
            self::Kuliah => ['fill' => '#2f67c9', 'edge' => '#2f67c9', 'text' => '#ffffff'],
            self::Dipinjam => ['fill' => '#c8102e', 'edge' => '#c8102e', 'text' => '#ffffff'],
            self::Menunggu => ['fill' => '#fbbf24', 'edge' => '#78350f', 'text' => '#1c1100'],
            self::Perawatan => ['fill' => '#4b5563', 'edge' => '#4b5563', 'text' => '#ffffff'],
            self::TidakBisa => ['fill' => '#e7e7e4', 'edge' => '#a3a3a3', 'text' => '#52525b'],
            self::Disetujui => ['fill' => '#ffffff', 'edge' => '#c8102e', 'text' => '#a00d25'],
            self::Ditolak => ['fill' => '#7f1d1d', 'edge' => '#7f1d1d', 'text' => '#ffffff'],
        };
    }

    /** Bingkai putus-putus (menunggu persetujuan). */
    public function isDashed(): bool
    {
        return $this === self::Menunggu;
    }

    /** Nama warna Filament yang didaftarkan di panel. */
    public function filamentColor(): string
    {
        return 'st-'.str_replace('_', '-', $this->value);
    }

    /**
     * Warna untuk ->colors() panel. Status bergaya garis tepi (fill putih) memakai warna tepinya.
     *
     * @return array<string, array<int, string>>
     */
    public static function filamentColors(): array
    {
        $colors = [];
        foreach (self::cases() as $tone) {
            $palette = $tone->colors();
            $colors[$tone->filamentColor()] = Color::hex($palette['fill'] === '#ffffff' ? $palette['edge'] : $palette['fill']);
        }

        return $colors;
    }

    /** Deklarasi variabel CSS semua nada, untuk <style> di layout situs dan panel. */
    public static function cssVariables(): string
    {
        $declarations = [];
        foreach (self::cases() as $tone) {
            foreach ($tone->colors() as $part => $hex) {
                $declarations[] = "--tone-{$tone->value}-{$part}:{$hex}";
            }
        }

        return ':root{'.implode(';', $declarations).'}';
    }
}
