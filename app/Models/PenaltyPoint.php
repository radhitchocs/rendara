<?php

namespace App\Models;

use App\Enums\PenaltyReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Poin sanksi; trigger memblokir akun bila total dalam jendela waktu ≥ ambang (rule_settings). */
class PenaltyPoint extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'booking_id', 'reason', 'points', 'note', 'created_by'];

    protected function casts(): array
    {
        return ['reason' => PenaltyReason::class, 'points' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
