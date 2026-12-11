<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Antrean: booking draft yang dinaikkan otomatis (fn_promote_waitlist) saat slot dilepas. */
class Waitlist extends Model
{
    protected $fillable = ['booking_id', 'status'];

    protected function casts(): array
    {
        return ['promoted_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
