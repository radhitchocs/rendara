<?php

namespace App\Models;

use App\Enums\VehicleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class VehicleCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'name',
        'slug',
    ];

    protected function casts(): array
    {
        return [
            'type' => VehicleType::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (VehicleCategory $category) {
            if (empty($category->slug)) {
                $category->slug = Str::slug($category->name);
            }
        });
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class, 'category_id');
    }

    public function scopeCars(Builder $query): Builder
    {
        return $query->where('type', VehicleType::Car);
    }

    public function scopeMotorcycles(Builder $query): Builder
    {
        return $query->where('type', VehicleType::Motorcycle);
    }

    public function isCar(): bool
    {
        return $this->type === VehicleType::Car;
    }

    public function isMotorcycle(): bool
    {
        return $this->type === VehicleType::Motorcycle;
    }
}
