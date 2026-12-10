<?php

namespace App\Models;

use App\Enums\Role;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'unit_id', 'identity_number', 'phone'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'blocked_until' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function penaltyPoints(): HasMany
    {
        return $this->hasMany(PenaltyPoint::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->role->isBorrower();
    }

    public function isBlocked(): bool
    {
        return $this->blocked_until !== null && $this->blocked_until->isFuture();
    }

    /**
     * Unit yang dikelola akun ini (konteks RLS app.unit_ids).
     *
     * @return array<int, int>
     */
    public function managedUnitIds(): array
    {
        return $this->role->isUnitManager() && $this->unit_id ? [$this->unit_id] : [];
    }

    /** Poin sanksi dalam jendela penghitungan blokir. */
    public function activePenaltyPoints(): int
    {
        return (int) $this->penaltyPoints()->where('created_at', '>=', now()->subDays(90))->sum('points');
    }
}
