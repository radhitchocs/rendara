<?php

namespace App\Enums;

enum PenaltyType: string
{
    case Late = 'late';
    case Damage = 'damage';
    case Fuel = 'fuel';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Late => 'Keterlambatan Pengembalian',
            self::Damage => 'Kerusakan Kendaraan',
            self::Fuel => 'Penggantian BBM',
            self::Other => 'Lain-lain',
        };
    }
}
