<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Username Instagram tanpa "@", siap dipakai di `https://instagram.com/{username}`.
 * "@namarental", "https://www.instagram.com/namarental/?hl=id", dan "instagram.com/namarental" → "namarental".
 *
 * @implements CastsAttributes<?string, mixed>
 */
class InstagramHandle implements CastsAttributes
{
    /** Aturan username Instagram (dipakai validasi form). */
    public const PATTERN = '/^[A-Za-z0-9._]{1,30}$/';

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
        $handle = trim((string) $value);

        if (preg_match('~instagram\.com/([^/?#\s]+)~i', $handle, $match)) {
            $handle = $match[1];
        }

        $handle = ltrim($handle, '@ ');

        return $handle === '' ? null : $handle;
    }
}
