@props(['booking'])
{{-- Status pengajuan sebagai timeline langkah: diajukan → pengelola → (Wakil Dekan II) → disetujui → dipinjam → selesai --}}
@php
    use App\Enums\BookingStatus as S;

    $status = $booking->status;
    $approvals = $booking->approvals->keyBy('level');
    $time = fn ($value) => $value?->timezone('Asia/Jakarta')->translatedFormat('j M Y, H.i');
    $stopped = in_array($status, [S::Ditolak, S::Dibatalkan, S::Kedaluwarsa], true);
    $approved = in_array($status, [S::Disetujui, S::Dipinjam, S::Selesai, S::Terlambat], true);

    $approvalStep = function (int $level, string $title) use ($approvals, $time) {
        $approval = $approvals->get($level);
        $decision = $approval?->decision->value;

        return [
            'title' => $title,
            'state' => match ($decision) {
                'disetujui' => 'done',
                'ditolak' => 'failed',
                'menunggu' => 'current',
                default => 'todo',
            },
            'detail' => match ($decision) {
                'disetujui' => trim(($approval->approver?->name ?? '').' · '.$time($approval->decided_at), ' ·'),
                'ditolak' => 'Ditolak'.($approval->note ? ': “'.$approval->note.'”' : ''),
                'menunggu' => 'Sedang menunggu',
                default => null,
            },
        ];
    };

    $steps = [[
        'title' => $status === S::Draft ? 'Daftar tunggu' : 'Diajukan',
        'state' => $status === S::Draft ? 'current' : 'done',
        'detail' => $status === S::Draft ? 'Naik otomatis bila slot dilepas' : $time($booking->submitted_at),
    ]];
    $steps[] = $approvalStep(1, $booking->unit->name);
    if ($booking->required_levels === 2) {
        $steps[] = $approvalStep(2, 'Wakil Dekan II');
    }
    $steps[] = ['title' => 'Disetujui', 'state' => $approved ? 'done' : 'todo', 'detail' => $approved ? $time($booking->approved_at) : null];
    $steps[] = [
        'title' => 'Dipinjam',
        'state' => match (true) {
            in_array($status, [S::Selesai], true) => 'done',
            $status === S::Dipinjam => 'current',
            $status === S::Terlambat => 'failed',
            default => 'todo',
        },
        'detail' => $status === S::Terlambat ? 'Terlambat dikembalikan' : $time($booking->handover?->checked_out_at),
    ];
    $steps[] = ['title' => 'Selesai', 'state' => $status === S::Selesai ? 'done' : 'todo', 'detail' => $time($booking->handover?->checked_in_at)];

    if ($stopped && ! collect($steps)->contains('state', 'failed')) {
        $index = collect($steps)->search(fn ($step) => $step['state'] !== 'done');
        $steps[$index === false ? count($steps) - 1 : $index] = [
            'title' => $status->label(),
            'state' => 'failed',
            'detail' => $booking->cancel_reason ?? $time($booking->cancelled_at),
        ];
    }
    if ($stopped) {
        $steps = array_map(fn ($step) => $step['state'] === 'current' ? [...$step, 'state' => 'todo', 'detail' => null] : $step, $steps);
    }
@endphp

<ol {{ $attributes->merge(['class' => 'relative']) }} aria-label="Tahapan pengajuan">
    @foreach ($steps as $index => $step)
        <li class="relative flex gap-4 pb-6 last:pb-0">
            @unless ($loop->last)
                <span @class(['absolute left-[15px] top-8 h-[calc(100%-2rem)] w-[3px]', 'bg-ink' => $step['state'] === 'done', 'bg-gray-300' => $step['state'] !== 'done']) aria-hidden="true"></span>
            @endunless
            <span @class([
                'relative z-10 flex h-8 w-8 flex-none items-center justify-center rounded-full border-[3px] text-sm font-extrabold tabular-nums',
                'border-ink bg-ink text-white' => $step['state'] === 'done',
                'border-brand bg-white text-brand' => $step['state'] === 'current',
                'border-red-700 bg-red-700 text-white' => $step['state'] === 'failed',
                'border-gray-300 bg-white text-gray-600' => $step['state'] === 'todo',
            ]) aria-hidden="true">{{ $step['state'] === 'failed' ? '×' : ($step['state'] === 'done' ? '✓' : $index + 1) }}</span>
            <div class="pt-0.5">
                <p @class(['text-[16px] font-bold', 'text-ink' => $step['state'] !== 'todo', 'text-gray-600' => $step['state'] === 'todo', 'text-red-800' => $step['state'] === 'failed'])>
                    {{ $step['title'] }}
                    <span class="sr-only">— {{ ['done' => 'selesai', 'current' => 'sedang berlangsung', 'failed' => 'berhenti', 'todo' => 'belum'][$step['state']] }}</span>
                </p>
                @if ($step['detail'])
                    <p @class(['text-[15px]', 'text-brand font-semibold' => $step['state'] === 'current', 'text-red-800' => $step['state'] === 'failed', 'text-gray-700' => ! in_array($step['state'], ['current', 'failed'], true)])>{{ $step['detail'] }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
