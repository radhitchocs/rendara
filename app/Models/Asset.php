<?php

namespace App\Models;

use App\Enums\AssetStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Alat ber-nomor seri: satu unit hanya untuk satu peminjam per waktu (dikunci occupancies). */
class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'unit_id', 'room_id', 'code', 'name', 'category', 'brand', 'serial_number', 'status',
        'approval_levels', 'estimated_value', 'is_bookable', 'is_verified', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssetStatus::class,
            'approval_levels' => 'integer',
            'estimated_value' => 'decimal:2',
            'is_bookable' => 'boolean',
            'is_verified' => 'boolean',
        ];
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
