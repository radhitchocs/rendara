<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case Available = 'available';
    case Rented = 'rented';
    case Maintenance = 'maintenance';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Rented => 'Disewa',
            self::Maintenance => 'Perawatan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Rented => 'warning',
            self::Maintenance => 'danger',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Available => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::Rented => 'bg-amber-100 text-amber-800 border-amber-300',
            self::Maintenance => 'bg-rose-100 text-rose-800 border-rose-300',
        };
    }
}
