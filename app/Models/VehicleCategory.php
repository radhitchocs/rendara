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

    /**
     * Label pendek untuk chip filter peta, mis. "MPV Keluarga" → "MPV",
     * "Motor Matic" → "Matic", "City Car / Hatchback" → "City Car".
     */
    public function chipLabel(): string
    {
        $name = trim((string) preg_split('/\s+[\/&]\s+/', $this->name)[0]);
        $words = preg_split('/\s+/', $name);

        if (count($words) > 1 && strcasecmp($words[0], 'Motor') === 0) {
            array_shift($words);
        }

        if (count($words) > 1 && in_array(strtolower($words[0]), ['city'], true)) {
            return $words[0].' '.$words[1];
        }

        return $words[0];
    }
}
