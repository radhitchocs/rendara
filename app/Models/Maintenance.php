<?php

namespace App\Models;

use App\Casts\TimeRange;
use App\Enums\MaintenanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Perawatan ruang/aset; selama terjadwal/berjalan ikut mengunci jadwal (occupancies). */
class Maintenance extends Model
{
    protected $fillable = ['unit_id', 'room_id', 'asset_id', 'title', 'description', 'period', 'cost', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['period' => TimeRange::class, 'cost' => 'decimal:2', 'status' => MaintenanceStatus::class];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }
}
