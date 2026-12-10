<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lantai beserta denahnya. plan_json: { viewBox, outline, rooms: [{code, x, y, w, h, door}], decor: [...] }
 * — renderer denah generik membaca JSON ini sehingga gedung lain cukup ditambah datanya.
 */
class Floor extends Model
{
    use HasFactory;

    protected $fillable = ['building_id', 'number', 'name', 'plan_json'];

    protected function casts(): array
    {
        return ['plan_json' => 'array'];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
