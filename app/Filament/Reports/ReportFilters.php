<?php

namespace App\Filament\Reports;

use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Filter laporan yang sudah divalidasi. Laboran/TU selalu dikunci ke unitnya sendiri — nilai
 * unit_id dari request diabaikan — dan nilai ini diteruskan ke function PostgreSQL, sehingga
 * pembatasan data terjadi di query, bukan hanya di tampilan.
 */
final readonly class ReportFilters
{
    public const MAX_DAYS = 366;

    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public ?int $unitId,
        public ?string $unitName,
    ) {}

    public static function fromRequest(Request $request, User $user): self
    {
        $data = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
        ], [
            'start.required' => 'Tanggal awal wajib diisi.',
            'end.required' => 'Tanggal akhir wajib diisi.',
            'end.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $start = CarbonImmutable::createFromFormat('Y-m-d', $data['start'], 'Asia/Jakarta')->startOfDay();
        $end = CarbonImmutable::createFromFormat('Y-m-d', $data['end'], 'Asia/Jakarta')->startOfDay();

        if ($start->diffInDays($end) + 1 > self::MAX_DAYS) {
            throw ValidationException::withMessages(['end' => 'Periode laporan maksimal '.self::MAX_DAYS.' hari.']);
        }

        $unitId = $user->role->isUnitManager()
            ? ($user->managedUnitIds()[0] ?? 0)
            : (isset($data['unit_id']) ? (int) $data['unit_id'] : null);

        return new self($start, $end, $unitId, $unitId ? Unit::whereKey($unitId)->value('name') : null);
    }

    public function periodLabel(): string
    {
        return $this->start->locale('id')->translatedFormat('j M Y').' – '.$this->end->locale('id')->translatedFormat('j M Y');
    }

    public function unitLabel(): string
    {
        return $this->unitName ?? 'Semua unit';
    }
}
