<?php

namespace App\Models;

use App\Casts\TimeRange;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengunci jadwal tunggal (EXCLUDE resource_key =, period &&). Hanya ditulis trigger database:
 * slot kuliah, item peminjaman (ruang/aset), dan perawatan.
 */
class Occupancy extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['period' => TimeRange::class];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function courseSchedule(): BelongsTo
    {
        return $this->belongsTo(CourseSchedule::class);
    }
}
