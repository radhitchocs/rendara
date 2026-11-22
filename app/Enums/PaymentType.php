<?php

namespace App\Enums;

enum PaymentType: string
{
    case Dp = 'dp';
    case Full = 'full';
    case Penalty = 'penalty';

    public function label(): string
    {
        return match ($this) {
            self::Dp => 'Uang Muka (DP)',
            self::Full => 'Pelunasan Penuh',
            self::Penalty => 'Pembayaran Denda',
        };
    }
}
