<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'rental_id',
        'type',
        'amount',
        'method',
        'sender_name',
        'proof_path',
        'status',
        'verified_by',
        'verified_at',
        'rejection_note',
    ];

    protected function casts(): array
    {
        return [
            'type' => PaymentType::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Pending);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::Verified);
    }

    public function getProofUrlAttribute(): ?string
    {
        if (! $this->proof_path) {
            return null;
        }

        // Check if using local public disk or S3/Supabase private storage
        $disk = config('filesystems.default', 'public');

        if ($disk === 's3') {
            try {
                return Storage::disk('s3')->temporaryUrl($this->proof_path, now()->addMinutes(15));
            } catch (\Throwable $e) {
                return null;
            }
        }

        return Storage::disk('public')->url($this->proof_path);
    }
}
