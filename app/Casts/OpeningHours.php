<?php

namespace App\Casts;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Jam operasional mitra (kolom jsonb `partners.opening_hours`).
 *
 * Bentuk standar yang disimpan dan dibaca, selalu lengkap tujuh hari:
 * ['senin' => ['open' => '08:00', 'close' => '20:00', 'closed' => false, 'all_day' => false], ...]
 *
 * Masukan lama/bebas tetap dibaca: nama hari berhuruf kapital atau singkatan ("Senin", "Jum'at",
 * "sab"), teks "24 jam" / "Tutup", jam berpemisah titik ("08.00"), jam satu digit ("8:00"),
 * pemisah en dash / "s/d" / "sampai", detik ("08:00:00"), serta state form admin (`mode`).
 * Jam tutup yang lebih kecil dari jam buka berarti buka melewati tengah malam (20:00 - 02:00).
 *
 * @implements CastsAttributes<array<string, array{open: ?string, close: ?string, closed: bool, all_day: bool}>, mixed>
 */
class OpeningHours implements CastsAttributes
{
    public const DAYS = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public const TIMEZONE = 'Asia/Jakarta';

    /** Pilihan mode di form admin. */
    public const MODES = [
        'hours' => 'Jam tertentu',
        'all_day' => 'Buka 24 jam',
        'closed' => 'Tutup',
    ];

    /** Tiga huruf awal nama hari (setelah huruf kecil & tanpa tanda baca) → kunci hari. */
    private const DAY_PREFIXES = [
        'sen' => 'senin', 'sel' => 'selasa', 'rab' => 'rabu', 'kam' => 'kamis',
        'jum' => 'jumat', 'sab' => 'sabtu', 'min' => 'minggu', 'aha' => 'minggu',
    ];

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, array{open: ?string, close: ?string, closed: bool, all_day: bool}>
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): array
    {
        return self::normalize($value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        return json_encode(self::normalize($value), JSON_THROW_ON_ERROR);
    }

    /**
     * Ubah masukan apa pun menjadi bentuk standar tujuh hari. Hari yang tidak terbaca dianggap tutup.
     *
     * @return array<string, array{open: ?string, close: ?string, closed: bool, all_day: bool}>
     */
    public static function normalize(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        $byDay = [];

        foreach (is_array($raw) ? $raw : [] as $key => $value) {
            $day = self::dayKey((string) $key);

            if ($day !== null && ! isset($byDay[$day])) {
                $byDay[$day] = $value;
            }
        }

        $normalized = [];

        foreach (self::DAYS as $day) {
            $normalized[$day] = self::normalizeDay($byDay[$day] ?? null);
        }

        return $normalized;
    }

    /**
     * State form admin: mode + jam per hari.
     *
     * @return array<string, array{mode: string, open: ?string, close: ?string}>
     */
    public static function toFormState(mixed $raw): array
    {
        return collect(self::normalize($raw))
            ->map(fn (array $day): array => [
                'mode' => match (true) {
                    $day['closed'] => 'closed',
                    $day['all_day'] => 'all_day',
                    default => 'hours',
                },
                'open' => $day['all_day'] ? null : $day['open'],
                'close' => $day['all_day'] ? null : $day['close'],
            ])
            ->all();
    }

    /**
     * Apakah buka pada waktu tertentu (dihitung dalam WIB), termasuk sisa jam buka
     * hari sebelumnya yang melewati tengah malam.
     *
     * @param  array<string, array{open: ?string, close: ?string, closed: bool, all_day: bool}>  $hours
     */
    public static function isOpenAt(array $hours, CarbonInterface $at): bool
    {
        $at = $at->copy()->setTimezone(self::TIMEZONE);
        $minute = $at->hour * 60 + $at->minute;
        $today = $hours[self::DAYS[$at->dayOfWeekIso - 1]] ?? null;
        $yesterday = $hours[self::DAYS[($at->dayOfWeekIso + 5) % 7]] ?? null;

        if ($today && $today['all_day']) {
            return true;
        }

        if ($today && ! $today['closed']) {
            $open = self::minutes($today['open']);
            $close = self::minutes($today['close']);

            if ($close > $open ? $minute >= $open && $minute < $close : $minute >= $open) {
                return true;
            }
        }

        if ($yesterday && ! $yesterday['closed'] && ! $yesterday['all_day']) {
            $close = self::minutes($yesterday['close']);

            return $close < self::minutes($yesterday['open']) && $minute < $close;
        }

        return false;
    }

    /**
     * Label satu hari: "08:00 - 20:00", "24 jam", atau "Tutup".
     *
     * @param  array{open: ?string, close: ?string, closed: bool, all_day: bool}  $day
     */
    public static function label(array $day): string
    {
        return match (true) {
            $day['closed'] => 'Tutup',
            $day['all_day'] => '24 jam',
            default => "{$day['open']} - {$day['close']}",
        };
    }

    /**
     * Kunci hari dari WIB saat ini atau waktu tertentu.
     */
    public static function dayKeyAt(CarbonInterface $at): string
    {
        return self::DAYS[$at->copy()->setTimezone(self::TIMEZONE)->dayOfWeekIso - 1];
    }

    private static function dayKey(string $key): ?string
    {
        $letters = preg_replace('/[^a-z]/', '', Str::lower($key));

        return self::DAY_PREFIXES[substr($letters, 0, 3)] ?? null;
    }

    /**
     * @return array{open: ?string, close: ?string, closed: bool, all_day: bool}
     */
    private static function normalizeDay(mixed $value): array
    {
        if (is_array($value)) {
            $mode = $value['mode'] ?? null;

            return match (true) {
                $mode === 'closed', $mode === null && ! empty($value['closed']) => self::closedDay(),
                $mode === 'all_day', $mode === null && ! empty($value['all_day']) => self::allDay(),
                default => self::range($value['open'] ?? null, $value['close'] ?? null),
            };
        }

        if (! is_string($value)) {
            return self::closedDay();
        }

        $text = Str::lower(trim($value));

        if ($text === '' || preg_match('/tutup|libur|closed/', $text)) {
            return self::closedDay();
        }

        if (preg_match('/24\s*(jam|j\b|hours?|h\b)|non\s*-?\s*stop/', $text)) {
            return self::allDay();
        }

        $parts = preg_split('/\s*(?:-|–|—|s\/d|s\.d\.?|sd|sampai|hingga|to)\s*/u', $text);

        return count($parts) === 2 ? self::range($parts[0], $parts[1]) : self::closedDay();
    }

    /**
     * @return array{open: ?string, close: ?string, closed: bool, all_day: bool}
     */
    private static function range(mixed $open, mixed $close): array
    {
        $open = self::time($open, allowEndOfDay: false);
        $close = self::time($close, allowEndOfDay: true);

        if ($open === null || $close === null) {
            return self::closedDay();
        }

        if ($open === $close || ($open === '00:00' && in_array($close, ['23:59', '24:00'], true))) {
            return self::allDay();
        }

        return ['open' => $open, 'close' => $close, 'closed' => false, 'all_day' => false];
    }

    /**
     * "8", "8:00", "08.00", "08:00:00" → "08:00". Jam tidak valid → null.
     */
    private static function time(mixed $value, bool $allowEndOfDay): ?string
    {
        if (! is_string($value) || ! preg_match('/^(\d{1,2})(?:[:.](\d{2}))?(?:[:.]\d{2})?$/', trim($value), $match)) {
            return null;
        }

        $hour = (int) $match[1];
        $minute = (int) ($match[2] ?? 0);

        if ($minute > 59 || $hour > 24 || ($hour === 24 && ($minute > 0 || ! $allowEndOfDay))) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    private static function minutes(?string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', (string) $time) + [0, 0]);

        return $hour * 60 + $minute;
    }

    /**
     * @return array{open: null, close: null, closed: true, all_day: false}
     */
    private static function closedDay(): array
    {
        return ['open' => null, 'close' => null, 'closed' => true, 'all_day' => false];
    }

    /**
     * @return array{open: string, close: string, closed: false, all_day: true}
     */
    private static function allDay(): array
    {
        return ['open' => '00:00', 'close' => '24:00', 'closed' => false, 'all_day' => true];
    }
}
