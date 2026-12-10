<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Persetujuan bertingkat; dibuat trigger saat pengajuan, keputusan divalidasi trigger. */
class Approval extends Model
{
    protected $fillable = ['booking_id', 'level', 'approver_role', 'approver_id', 'decision', 'note'];

    protected function casts(): array
    {
        return ['level' => 'integer', 'decision' => ApprovalDecision::class, 'decided_at' => 'datetime'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
