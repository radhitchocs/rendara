<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Serah-terima (checked_out_*) dan pengembalian (checked_in_*); keterlambatan dihitung trigger. */
class Handover extends Model
{
    protected $fillable = [
        'booking_id', 'checked_out_at', 'checked_out_by', 'condition_out', 'notes_out', 'photo_out_path',
        'checked_in_at', 'checked_in_by', 'condition_in', 'notes_in', 'photo_in_path', 'is_damaged', 'damage_note',
    ];

    protected function casts(): array
    {
        return [
            'checked_out_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'condition_out' => 'array',
            'condition_in' => 'array',
            'is_damaged' => 'boolean',
            'late_minutes' => 'integer',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }
}
