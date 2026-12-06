<?php

namespace App\Filament\Reports;

use App\Models\Partner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Filter laporan yang sudah divalidasi. Akun mitra selalu dikunci ke mitranya sendiri —
 * nilai partner_id dari request diabaikan — dan nilai ini diteruskan ke function PostgreSQL,
 * sehingga pembatasan data terjadi di query, bukan hanya di tampilan.
 */
final readonly class ReportFilters
{
    public const MAX_DAYS = 366;

    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
        public ?int $partnerId,
        public ?string $partnerName,
    ) {}

    public static function fromRequest(Request $request, User $user): self
    {
        $data = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'],
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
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

        $partnerId = $user->isPartner()
            ? $user->partner_id
            : (isset($data['partner_id']) ? (int) $data['partner_id'] : null);

        return new self($start, $end, $partnerId, $partnerId ? Partner::whereKey($partnerId)->value('name') : null);
    }

    public function periodLabel(): string
    {
        return $this->start->locale('id')->translatedFormat('j M Y').' – '.$this->end->locale('id')->translatedFormat('j M Y');
    }

    public function partnerLabel(): string
    {
        return $this->partnerName ?? 'Semua mitra';
    }
}
