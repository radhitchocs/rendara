<?php

namespace App\Enums;

enum RentalStatus: string
{
    case PendingPayment = 'pending_payment';
    case AwaitingVerification = 'awaiting_verification';
    case Confirmed = 'confirmed';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Determines whether transition to another status is allowed.
     * Rules from PRD:
     * pending_payment -> awaiting_verification -> confirmed -> active -> completed
     * awaiting_verification -> pending_payment (rejection)
     * any status before active -> cancelled
     */
    public function canTransitionTo(self $target): bool
    {
        if ($this === $target) {
            return false;
        }

        return match ($this) {
            self::PendingPayment => in_array($target, [
                self::AwaitingVerification,
                self::Cancelled,
            ], true),

            self::AwaitingVerification => in_array($target, [
                self::Confirmed,
                self::PendingPayment,
                self::Cancelled,
            ], true),

            self::Confirmed => in_array($target, [
                self::Active,
                self::Cancelled,
            ], true),

            self::Active => in_array($target, [
                self::Completed,
            ], true),

            self::Completed, self::Cancelled => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Menunggu Pembayaran',
            self::AwaitingVerification => 'Menunggu Verifikasi',
            self::Confirmed => 'Terkonfirmasi',
            self::Active => 'Sedang Berjalan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::AwaitingVerification => 'info',
            self::Confirmed => 'primary',
            self::Active => 'success',
            self::Completed => 'gray',
            self::Cancelled => 'danger',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PendingPayment => 'bg-amber-100 text-amber-800 border-amber-300',
            self::AwaitingVerification => 'bg-sky-100 text-sky-800 border-sky-300',
            self::Confirmed => 'bg-indigo-100 text-indigo-800 border-indigo-300',
            self::Active => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            self::Completed => 'bg-slate-100 text-slate-800 border-slate-300',
            self::Cancelled => 'bg-rose-100 text-rose-800 border-rose-300',
        };
    }
}
