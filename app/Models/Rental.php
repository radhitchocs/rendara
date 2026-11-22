<?php

namespace App\Models;

use App\Enums\RentalStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Rental extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_code',
        'customer_id',
        'vehicle_id',
        'driver_id',
        'start_date',
        'end_date',
        'returned_at',
        'status',
        'daily_rate_snapshot',
        'driver_fee_snapshot',
        'total_amount',
        'odometer_start',
        'odometer_end',
        'notes',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'returned_at' => 'datetime',
            'expires_at' => 'datetime',
            'status' => RentalStatus::class,
            'daily_rate_snapshot' => 'decimal:2',
            'driver_fee_snapshot' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'odometer_start' => 'integer',
            'odometer_end' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class);
    }

    public function balance(): HasOne
    {
        return $this->hasOne(RentalBalance::class, 'rental_id');
    }

    public function getDurationDaysAttribute(): int
    {
        if ($this->start_date && $this->end_date) {
            return (int) $this->start_date->diffInDays($this->end_date) + 1;
        }

        return 0;
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === RentalStatus::Active && Carbon::today()->gt($this->end_date);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', RentalStatus::Active);
    }

    public function scopePendingPayment(Builder $query): Builder
    {
        return $query->where('status', RentalStatus::PendingPayment);
    }

    public function scopeAwaitingVerification(Builder $query): Builder
    {
        return $query->where('status', RentalStatus::AwaitingVerification);
    }
}
