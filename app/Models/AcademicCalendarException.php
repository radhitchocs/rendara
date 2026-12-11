<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Libur / UTS / UAS: jadwal kuliah tidak dibentangkan pada tanggal ini (trigger re-expand). */
class AcademicCalendarException extends Model
{
    protected $fillable = ['semester_id', 'name', 'kind', 'starts_on', 'ends_on', 'blocks_courses'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'blocks_courses' => 'boolean'];
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
