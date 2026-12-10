<?php

namespace App\Models;

use App\Enums\RoomType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'floor_id', 'unit_id', 'code', 'name', 'room_type', 'capacity', 'is_bookable',
        'approval_levels', 'description', 'photo_path', 'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'room_type' => RoomType::class,
            'capacity' => 'integer',
            'is_bookable' => 'boolean',
            'approval_levels' => 'integer',
            'is_verified' => 'boolean',
        ];
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class, 'room_facility')->withPivot('quantity');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function assetStocks(): HasMany
    {
        return $this->hasMany(AssetStock::class);
    }

    public function courseSchedules(): HasMany
    {
        return $this->hasMany(CourseSchedule::class);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(Occupancy::class);
    }

    public function resourceKey(): string
    {
        return 'room:'.$this->id;
    }
}
