<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Nomor WhatsApp dalam format internasional tanpa tanda baca, siap dipakai di `https://wa.me/{nomor}`.
 * "0812-3456-7890", "+62 812 3456 7890", dan "812 3456 7890" → "6281234567890".
 *
 * @implements CastsAttributes<?string, mixed>
 */
class WhatsappNumber implements CastsAttributes
{
    /** Pola nomor Indonesia setelah dinormalisasi (dipakai validasi form). */
    public const PATTERN = '/^62\d{8,13}$/';

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::normalize($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::normalize($value);
    }

    public static function normalize(mixed $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        return match (true) {
            $digits === '' => null,
            str_starts_with($digits, '0') => '62'.substr($digits, 1),
            str_starts_with($digits, '8') => '62'.$digits,
            default => $digits,
        };
    }
}
