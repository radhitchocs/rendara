<?php

namespace App\Enums;

enum AssetStatus: string
{
    case Tersedia = 'tersedia';
    case Dipinjam = 'dipinjam';
    case Perawatan = 'perawatan';
    case Rusak = 'rusak';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Tersedia => 'success',
            self::Dipinjam => 'primary',
            self::Perawatan => 'warning',
            self::Rusak => 'danger',
        };
    }
}
