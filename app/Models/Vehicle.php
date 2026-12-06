<?php

namespace App\Models;

use App\Casts\PlateNumber;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Vehicle extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id',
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
            'plate_number' => PlateNumber::class,
            'year' => 'integer',
            'seats' => 'integer',
            'daily_rate' => 'decimal:2',
            'transmission' => Transmission::class,
            'status' => VehicleStatus::class,
        ];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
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

    public function scopeCars(Builder $query): Builder
    {
        return $query->whereHas('category', fn ($q) => $q->where('type', VehicleType::Car));
    }

    public function scopeMotorcycles(Builder $query): Builder
    {
        return $query->whereHas('category', fn ($q) => $q->where('type', VehicleType::Motorcycle));
    }

    /**
     * Get vehicles available between given dates using the PostgreSQL function fn_available_vehicles.
     */
    public static function availableForDates(string $startDate, string $endDate, ?string $type = null, ?int $partnerId = null): Builder
    {
        $typeParam = $type ? "'{$type}'" : 'NULL';
        $partnerParam = $partnerId ? (int) $partnerId : 'NULL';

        return static::query()->from(
            DB::raw("fn_available_vehicles('{$startDate}'::date, '{$endDate}'::date, {$typeParam}, {$partnerParam}) AS vehicles")
        );
    }

    public function isCar(): bool
    {
        return $this->category?->isCar() ?? true;
    }

    public function isMotorcycle(): bool
    {
        return $this->category?->isMotorcycle() ?? false;
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->brand} {$this->model} ({$this->year})";
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo_path) {
            return Storage::disk(config('filesystems.media_disk'))->url($this->photo_path);
        }

        return asset($this->isMotorcycle() ? 'images/motorcycle-placeholder.svg' : 'images/car-placeholder.svg');
    }
}
