<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PartnerMap extends Model
{
    protected $table = 'v_partner_map';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => 'array',
            'cars_count' => 'integer',
            'motorcycles_count' => 'integer',
            'min_daily_rate_car' => 'float',
            'min_daily_rate_motorcycle' => 'float',
            'starting_price' => 'float',
        ];
    }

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

        if (! $hours || ! isset($hours['open'], $hours['close'])) {
            return false;
        }

        $currentTime = $now->format('H:i');

        return $currentTime >= $hours['open'] && $currentTime <= $hours['close'];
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

        if (! $hours || ! isset($hours['open'], $hours['close'])) {
            return 'Tutup Hari Ini';
        }

        return "{$hours['open']} - {$hours['close']} WIB";
    }

    public function getVehicleTypesSummary(): string
    {
        if ($this->cars_count > 0 && $this->motorcycles_count > 0) {
            return 'Mobil & Motor';
        }

        if ($this->cars_count > 0) {
            return 'Mobil';
        }

        return 'Motor';
    }
}
