<?php

namespace App\Models;

use App\Casts\TimeRange;
use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Pengajuan peminjaman. Dibuat sebagai draft, item ditambahkan, lalu status diubah ke "diajukan" —
 * trigger database mengunci slot (occupancies), mengecek stok/kapasitas/blokir, dan membuat persetujuan.
 */
class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'user_id', 'unit_id', 'purpose', 'description', 'organization', 'participants',
        'period', 'status', 'letter_path', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'period' => TimeRange::class,
            'status' => BookingStatus::class,
            'participants' => 'integer',
            'required_levels' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class)->orderBy('level');
    }

    public function handover(): HasOne
    {
        return $this->hasOne(Handover::class);
    }

    public function waitlist(): HasOne
    {
        return $this->hasOne(Waitlist::class);
    }

    public function penaltyPoints(): HasMany
    {
        return $this->hasMany(PenaltyPoint::class);
    }

    public function periodLabel(): string
    {
        $period = $this->period;

        return $period
            ? $period['start']->locale('id')->translatedFormat('l, j M Y · H.i').'–'.$period['end']->format('H.i')
            : '-';
    }

    public function itemsSummary(): string
    {
        return $this->items->map(fn (BookingItem $item) => $item->label())->implode(', ');
    }
}
