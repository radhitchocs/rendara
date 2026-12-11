<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Lantai beserta denahnya. plan_json: { viewBox, outline, rooms: [{code, x, y, w, h, door}], decor: [...] }
 * — renderer denah generik membaca JSON ini sehingga gedung lain cukup ditambah datanya.
 */
class Floor extends Model
{
    use HasFactory;

    protected $fillable = ['building_id', 'number', 'name', 'plan_json'];

    protected function casts(): array
    {
        return ['plan_json' => 'array'];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    /**
     * Status setiap ruang lantai ini pada satu waktu, dalam satu query (CTE). Prioritas:
     * perawatan > kuliah > dipinjam/disetujui > menunggu > tidak bisa dipinjam > tersedia.
     * Ikut dikembalikan pemakaian berikutnya pada hari yang sama.
     *
     * @return array<string, array{status: string, label: ?string, until: ?string, next_at: ?string, next_label: ?string}>
     */
    public function roomStatusesAt(CarbonInterface $at): array
    {
        $rows = DB::select(<<<'SQL'
            WITH floor_rooms AS (
                SELECT id, code, is_bookable FROM rooms WHERE floor_id = :floor
            ), current_use AS (
                SELECT DISTINCT ON (o.room_id) o.room_id, o.source_type, o.state, o.label, upper(o.period) AS until
                FROM occupancies o
                JOIN floor_rooms r ON r.id = o.room_id
                WHERE o.period @> CAST(:at AS timestamptz)
                ORDER BY o.room_id, CASE o.source_type WHEN 'perawatan' THEN 0 WHEN 'kuliah' THEN 1 ELSE 2 END
            ), next_use AS (
                SELECT DISTINCT ON (o.room_id) o.room_id, lower(o.period) AS next_at, o.label AS next_label
                FROM occupancies o
                JOIN floor_rooms r ON r.id = o.room_id
                WHERE lower(o.period) > CAST(:at2 AS timestamptz)
                  AND (lower(o.period) AT TIME ZONE 'Asia/Jakarta')::date = (CAST(:at3 AS timestamptz) AT TIME ZONE 'Asia/Jakarta')::date
                ORDER BY o.room_id, lower(o.period)
            )
            SELECT r.code,
                   CASE
                       WHEN c.source_type = 'perawatan' THEN 'perawatan'
                       WHEN c.source_type = 'kuliah' THEN 'kuliah'
                       WHEN c.state IN ('disetujui', 'dipinjam', 'selesai') THEN 'dipinjam'
                       WHEN c.state = 'menunggu' THEN 'menunggu'
                       WHEN NOT r.is_bookable THEN 'tidak_bisa'
                       ELSE 'tersedia'
                   END AS status,
                   c.label,
                   to_char(c.until AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS until,
                   to_char(n.next_at AT TIME ZONE 'Asia/Jakarta', 'HH24:MI') AS next_at,
                   n.next_label
            FROM floor_rooms r
            LEFT JOIN current_use c ON c.room_id = r.id
            LEFT JOIN next_use n ON n.room_id = r.id
            SQL, ['floor' => $this->id, 'at' => $at->toIso8601String(), 'at2' => $at->toIso8601String(), 'at3' => $at->toIso8601String()]);

        return collect($rows)->keyBy('code')->map(fn (object $row) => [
            'status' => $row->status,
            'label' => $row->label,
            'until' => $row->until,
            'next_at' => $row->next_at,
            'next_label' => $row->next_label,
        ])->all();
    }
}
