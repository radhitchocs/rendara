<?php

namespace App\Enums;

enum ItemType: string
{
    case Ruang = 'ruang';
    case Aset = 'aset';
    case Stok = 'stok';

    public function label(): string
    {
        return match ($this) {
            self::Ruang => 'Ruang',
            self::Aset => 'Alat (nomor seri)',
            self::Stok => 'Alat berjumlah',
        };
    }
}
