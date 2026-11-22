<?php

namespace App\Models;

use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'plate_number',
        'brand',
        'model',
        'year',
        'transmission',
        'seats',
        'fuel_type',
        'daily_rate',
        'status',
        'photo_path',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'seats' => 'integer',
            'daily_rate' => 'decimal:2',
            'transmission' => Transmission::class,
            'status' => VehicleStatus::class,
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VehicleCategory::class, 'category_id');
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', VehicleStatus::Available);
    }

    /**
     * Get vehicles available between given dates using the PostgreSQL function fn_available_vehicles.
     */
    public static function availableForDates(string $startDate, string $endDate): Builder
    {
        return static::query()->from(
            DB::raw("fn_available_vehicles('{$startDate}'::date, '{$endDate}'::date) AS vehicles")
        );
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->brand} {$this->model} ({$this->year})";
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo_path && file_exists(public_path($this->photo_path))) {
            return asset($this->photo_path);
        }

        if ($this->photo_path && str_starts_with($this->photo_path, 'http')) {
            return $this->photo_path;
        }

        return asset('images/car-placeholder.svg');
    }
}
