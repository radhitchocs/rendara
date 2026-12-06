<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Nomor polisi dalam satu bentuk baku sehingga aturan UNIQUE tidak bisa diakali dengan huruf kecil
 * atau spasi: "b1234abc", " B  1234 abc " → "B 1234 ABC". Format khusus di luar pola umum
 * hanya dirapikan (huruf besar, satu spasi).
 *
 * @implements CastsAttributes<?string, mixed>
 */
class PlateNumber implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value;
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
        $plate = Str::upper(preg_replace('/\s+/', ' ', trim((string) $value)));

        if ($plate === '') {
            return null;
        }

        if (preg_match('/^([A-Z]{1,2})\s*(\d{1,4})\s*([A-Z]{0,3})$/', $plate, $match)) {
            return trim("{$match[1]} {$match[2]} {$match[3]}");
        }

        return $plate;
    }
}
