<?php

namespace App\Casts;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * Kolom PostgreSQL tstzrange ⇄ ['start' => CarbonImmutable, 'end' => CarbonImmutable] (WIB).
 * Rentang selalu [mulai, selesai) — selesai tidak termasuk, sama dengan constraint di database.
 *
 * @implements CastsAttributes<array{start: CarbonImmutable, end: CarbonImmutable}|null, mixed>
 */
class TimeRange implements CastsAttributes
{
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{start: CarbonImmutable, end: CarbonImmutable}|null
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return self::parse($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || is_string($value)) {
            return $value;
        }

        if (! is_array($value) || ! isset($value['start'], $value['end'])) {
            throw new InvalidArgumentException('Rentang waktu harus berupa [start, end].');
        }

        return self::literal($value['start'], $value['end']);
    }

    public static function literal(mixed $start, mixed $end): string
    {
        $format = fn (mixed $time): string => CarbonImmutable::parse($time, self::TIMEZONE)->format('Y-m-d H:i:sP');

        return '['.$format($start).','.$format($end).')';
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}|null
     */
    public static function parse(mixed $value): ?array
    {
        if (! is_string($value) || ! preg_match('/^[\[(]"?([^",]+)"?,"?([^",]+)"?[\])]$/', $value, $match)) {
            return null;
        }

        return [
            'start' => CarbonImmutable::parse($match[1])->setTimezone(self::TIMEZONE),
            'end' => CarbonImmutable::parse($match[2])->setTimezone(self::TIMEZONE),
        ];
    }
}
