<?php

namespace App\Enums;

enum PenaltyReason: string
{
    case Terlambat = 'terlambat';
    case Rusak = 'rusak';
    case TidakHadir = 'tidak_hadir';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Terlambat => 'Terlambat mengembalikan',
            self::Rusak => 'Kerusakan',
            self::TidakHadir => 'Tidak hadir / tidak mengambil',
            self::Lainnya => 'Lainnya',
        };
    }
}
