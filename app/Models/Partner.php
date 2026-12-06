<?php

namespace App\Models;

use App\Casts\InstagramHandle;
use App\Casts\OpeningHours;
use App\Casts\WhatsappNumber;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class Partner extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'address',
        'latitude',
        'longitude',
        'phone',
        'whatsapp',
        'instagram',
        'logo_path',
        'cover_path',
        'opening_hours',
        'bank_name',
        'bank_account_no',
        'bank_account_holder',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'opening_hours' => OpeningHours::class,
            'whatsapp' => WhatsappNumber::class,
            'instagram' => InstagramHandle::class,
            'is_active' => 'boolean',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function rentals(): HasManyThrough
    {
        return $this->hasManyThrough(Rental::class, Vehicle::class);
    }

    /**
     * URL logo (disk media) atau placeholder.
     */
    public function getLogoUrlAttribute(): string
    {
        return $this->logo_path
            ? Storage::disk(config('filesystems.media_disk'))->url($this->logo_path)
            : asset('images/partner-placeholder.svg');
    }

    /**
     * URL foto sampul (disk media) atau null bila belum diunggah.
     */
    public function getCoverUrlAttribute(): ?string
    {
        return $this->cover_path
            ? Storage::disk(config('filesystems.media_disk'))->url($this->cover_path)
            : null;
    }

    /**
     * Mengecek apakah mitra buka saat ini (WIB / Asia/Jakarta).
     */
    public function isOpenNow(?Carbon $now = null): bool
    {
        return OpeningHours::isOpenAt($this->opening_hours, $now ?? Carbon::now());
    }

    /**
     * Jam operasional per hari dalam bentuk standar (lihat {@see OpeningHours}):
     * ['senin' => ['open' => '08:00', 'close' => '21:00', 'closed' => false, 'all_day' => false], ...].
     *
     * @return array<string, array{open: ?string, close: ?string, closed: bool, all_day: bool}>
     */
    public function normalizedOpeningHours(): array
    {
        return $this->opening_hours;
    }

    public function getTodayHoursString(): string
    {
        $today = $this->opening_hours[OpeningHours::dayKeyAt(Carbon::now())];

        return match (true) {
            $today['closed'] => 'Tutup Hari Ini',
            $today['all_day'] => 'Buka 24 jam',
            default => OpeningHours::label($today).' WIB',
        };
    }
}
