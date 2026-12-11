<?php

namespace App\Enums;

enum Role: string
{
    case Mahasiswa = 'mahasiswa';
    case Ormawa = 'ormawa';
    case Dosen = 'dosen';
    case Laboran = 'laboran';
    case Tu = 'tu';
    case Pimpinan = 'pimpinan';
    case Superadmin = 'superadmin';

    public function label(): string
    {
        return match ($this) {
            self::Mahasiswa => 'Mahasiswa',
            self::Ormawa => 'Ormawa / Himpunan',
            self::Dosen => 'Dosen',
            self::Laboran => 'Laboran',
            self::Tu => 'Tata Usaha',
            self::Pimpinan => 'Pimpinan (Wakil Dekan II)',
            self::Superadmin => 'Superadmin',
        };
    }

    /** Peminjam memakai situs publik; pengelola memakai panel admin. */
    public function isBorrower(): bool
    {
        return in_array($this, [self::Mahasiswa, self::Ormawa, self::Dosen], true);
    }

    /** Pengelola unit (persetujuan tingkat 1, serah-terima, perawatan). */
    public function isUnitManager(): bool
    {
        return in_array($this, [self::Laboran, self::Tu], true);
    }

    public function seesAllUnits(): bool
    {
        return in_array($this, [self::Pimpinan, self::Superadmin], true);
    }
}
