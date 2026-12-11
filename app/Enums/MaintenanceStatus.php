<?php

namespace App\Enums;

enum MaintenanceStatus: string
{
    case Terjadwal = 'terjadwal';
    case Berjalan = 'berjalan';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Terjadwal => 'info',
            self::Berjalan => 'warning',
            self::Selesai => 'success',
            self::Dibatalkan => 'gray',
        };
    }
}
