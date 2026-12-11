<?php

namespace App\Enums;

/**
 * Mesin status peminjaman. Transisi yang sah ditegakkan trigger fn_trg_bookings_before.
 */
enum BookingStatus: string
{
    case Draft = 'draft';
    case Diajukan = 'diajukan';
    case Disetujui1 = 'disetujui_1';
    case Disetujui = 'disetujui';
    case Dipinjam = 'dipinjam';
    case Selesai = 'selesai';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';
    case Kedaluwarsa = 'kedaluwarsa';
    case Terlambat = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Daftar tunggu',
            self::Diajukan => 'Menunggu persetujuan',
            self::Disetujui1 => 'Disetujui tingkat 1',
            self::Disetujui => 'Disetujui',
            self::Dipinjam => 'Sedang dipinjam',
            self::Selesai => 'Selesai',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
            self::Kedaluwarsa => 'Kedaluwarsa',
            self::Terlambat => 'Terlambat dikembalikan',
        };
    }

    /** Nada warna (palet bersama situs, denah, dan Filament). */
    public function tone(): StatusTone
    {
        return match ($this) {
            self::Diajukan, self::Disetujui1 => StatusTone::Menunggu,
            self::Disetujui => StatusTone::Disetujui,
            self::Dipinjam => StatusTone::Dipinjam,
            self::Selesai => StatusTone::Selesai,
            self::Ditolak, self::Terlambat => StatusTone::Ditolak,
            self::Draft, self::Dibatalkan, self::Kedaluwarsa => StatusTone::TidakBisa,
        };
    }

    /** Warna Filament badge (didaftarkan dari StatusTone di panel). */
    public function color(): string
    {
        return $this->tone()->filamentColor();
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Diajukan, self::Disetujui1, self::Disetujui, self::Dipinjam, self::Terlambat], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this, [self::Draft, self::Diajukan, self::Disetujui1, self::Disetujui], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status) => [$status->value => $status->label()])->all();
    }
}
