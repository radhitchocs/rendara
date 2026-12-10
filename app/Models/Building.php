<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'short_name', 'address', 'opens_at', 'closes_at', 'is_verified'];

    protected function casts(): array
    {
        return ['is_verified' => 'boolean'];
    }

    public function floors(): HasMany
    {
        return $this->hasMany(Floor::class)->orderBy('number');
    }
}
