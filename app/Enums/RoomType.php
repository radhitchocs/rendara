<?php

namespace App\Enums;

enum RoomType: string
{
    case Kelas = 'kelas';
    case Lab = 'lab';
    case Seminar = 'seminar';
    case Kantor = 'kantor';
    case Perpustakaan = 'perpustakaan';
    case Toilet = 'toilet';
    case Teknis = 'teknis';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Kelas => 'Ruang kelas',
            self::Lab => 'Laboratorium',
            self::Seminar => 'Ruang seminar',
            self::Kantor => 'Kantor',
            self::Perpustakaan => 'Perpustakaan',
            self::Toilet => 'Toilet',
            self::Teknis => 'Ruang teknis',
            self::Lainnya => 'Lainnya',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type) => [$type->value => $type->label()])->all();
    }
}
