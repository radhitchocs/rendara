<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum VehicleType: string implements HasColor, HasIcon, HasLabel
{
    case Car = 'car';
    case Motorcycle = 'motorcycle';

    public function getLabel(): ?string
    {
        return $this->label();
    }

    public function label(): string
    {
        return match ($this) {
            self::Car => 'Mobil',
            self::Motorcycle => 'Motor',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Car => 'warning',
            self::Motorcycle => 'info',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Car => 'heroicon-o-truck',
            self::Motorcycle => 'heroicon-o-bolt',
        };
    }
}
