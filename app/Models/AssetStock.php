<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Alat berjumlah (mis. 10 kabel HDMI): total pinjaman beririsan ≤ quantity (fn_check_stock). */
class AssetStock extends Model
{
    use HasFactory;

    protected $fillable = ['unit_id', 'room_id', 'code', 'name', 'category', 'quantity', 'unit_label', 'approval_levels', 'is_verified'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'approval_levels' => 'integer', 'is_verified' => 'boolean'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
