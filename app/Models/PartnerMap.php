<?php

namespace App\Models;

use App\Casts\OpeningHours;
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
            'opening_hours' => OpeningHours::class,
            'cars_count' => 'integer',
            'motorcycles_count' => 'integer',
            'min_daily_rate_car' => 'float',
            'min_daily_rate_motorcycle' => 'float',
            'starting_price' => 'float',
        ];
    }

    public function isOpenNow(?Carbon $now = null): bool
    {
        return OpeningHours::isOpenAt($this->opening_hours, $now ?? Carbon::now());
    }

    public function getTodayHoursString(): string
    {
        $today = $this->opening_hours[OpeningHours::dayKeyAt(Carbon::now())];

        return match (true) {
            $today['closed'] => 'Tutup Hari Ini',
            $today['all_day'] => 'Buka 24 jam',
            default => OpeningHours::label($today).' WIB',
        };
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
