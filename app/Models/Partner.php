<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'address',
        'latitude',
        'longitude',
        'phone',
        'whatsapp',
        'instagram',
        'logo_path',
        'cover_path',
        'opening_hours',
        'bank_name',
        'bank_account_no',
        'bank_account_holder',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function rentals(): HasManyThrough
    {
        return $this->hasManyThrough(Rental::class, Vehicle::class);
    }

    /**
     * Mengecek apakah mitra buka saat ini (WIB / Asia/Jakarta)
     */
    public function isOpenNow(?Carbon $now = null): bool
    {
        $now = $now ? $now->timezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $daysMap = [
            0 => 'minggu',
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
        ];

        $dayKey = $daysMap[$now->dayOfWeek];
        $hours = $this->opening_hours[$dayKey] ?? null;

        if (! $hours) {
            return false;
        }

        $open = null;
        $close = null;

        if (is_array($hours)) {
            $open = $hours['open'] ?? null;
            $close = $hours['close'] ?? null;
        } elseif (is_string($hours) && str_contains($hours, '-')) {
            $parts = explode('-', $hours);
            $open = trim($parts[0]);
            $close = trim($parts[1]);
        }

        if (! $open || ! $close) {
            return false;
        }

        $currentTime = $now->format('H:i');

        return $currentTime >= $open && $currentTime <= $close;
    }

    public function getTodayHoursString(): string
    {
        $now = Carbon::now('Asia/Jakarta');
        $daysMap = [
            0 => 'minggu',
            1 => 'senin',
            2 => 'selasa',
            3 => 'rabu',
            4 => 'kamis',
            5 => 'jumat',
            6 => 'sabtu',
        ];

        $dayKey = $daysMap[$now->dayOfWeek];
        $hours = $this->opening_hours[$dayKey] ?? null;

        if (! $hours) {
            return 'Tutup Hari Ini';
        }

        if (is_string($hours)) {
            return strtolower($hours) === 'tutup' ? 'Tutup Hari Ini' : "{$hours} WIB";
        }

        if (is_array($hours) && isset($hours['open'], $hours['close'])) {
            return "{$hours['open']} - {$hours['close']} WIB";
        }

        return 'Tutup Hari Ini';
    }
}
