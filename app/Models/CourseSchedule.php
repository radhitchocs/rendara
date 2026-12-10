<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jadwal mingguan; trigger membentangkannya ke occupancies dengan generate_series. */
class CourseSchedule extends Model
{
    use HasFactory;

    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    protected $fillable = [
        'semester_id', 'room_id', 'course_code', 'course_name', 'class_name', 'lecturer',
        'study_program', 'day_of_week', 'starts_at', 'ends_at', 'is_verified',
    ];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer', 'is_verified' => 'boolean'];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(Occupancy::class);
    }
}
