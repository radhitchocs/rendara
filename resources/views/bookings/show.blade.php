@extends('layouts.app')

@section('title', $booking->code.' — SIPinjam FIK')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
    <a href="{{ route('bookings.index') }}" class="inline-flex items-center gap-1.5 text-sm text-gray-600 hover:text-ink"><x-lucide name="arrow-left" class="h-4 w-4" /> Pengajuan saya</a>

    <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="font-mono text-xs text-gray-500">{{ $booking->code }}</p>
            <h1 class="text-2xl font-bold text-ink">{{ $booking->purpose }}</h1>
            <p class="text-sm text-gray-600">{{ $booking->periodLabel() }} · {{ $booking->participants }} peserta</p>
        </div>
        <x-booking-status :status="$booking->status" class="text-sm" />
    </div>

    @if ($booking->waitlist?->status === 'menunggu')
        <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            Anda berada di <strong>daftar tunggu</strong>. Bila pemakaian lain pada jam ini dibatalkan atau ditolak, pengajuan ini otomatis naik menjadi "Menunggu persetujuan".
        </div>
    @endif

    @if ($booking->cancel_reason && in_array($booking->status->value, ['ditolak', 'dibatalkan'], true))
        <div class="mt-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
            <strong>{{ $booking->status === \App\Enums\BookingStatus::Ditolak ? 'Alasan penolakan' : 'Alasan pembatalan' }}:</strong> {{ $booking->cancel_reason }}
        </div>
    @endif

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <section class="rd-card p-5">
            <h2 class="font-semibold text-ink">Yang dipinjam</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($booking->items as $item)
                    <li class="flex justify-between gap-3"><span>{{ $item->label() }}</span><span class="text-gray-500">{{ $item->item_type->label() }}</span></li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-gray-500">Pengelola: {{ $booking->unit->name }}</p>
        </section>

        <section class="rd-card p-5">
            <h2 class="font-semibold text-ink">Persetujuan</h2>
            @if ($booking->approvals->isEmpty())
                <p class="mt-3 text-sm text-gray-500">Belum diajukan.</p>
            @endif
            <ol class="mt-3 space-y-3">
                @foreach ($booking->approvals as $approval)
                    <li class="flex items-start gap-3 text-sm">
                        <span @class([
                            'mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                            'bg-green-100 text-green-800' => $approval->decision->value === 'disetujui',
                            'bg-red-100 text-red-800' => $approval->decision->value === 'ditolak',
                            'bg-amber-100 text-amber-800' => $approval->decision->value === 'menunggu',
                            'bg-gray-100 text-gray-500' => $approval->decision->value === 'dibatalkan',
                        ])>{{ $approval->level }}</span>
                        <div>
                            <p class="font-medium">{{ $approval->level === 1 ? 'Pengelola unit' : 'Wakil Dekan II' }} — {{ $approval->decision->label() }}</p>
                            @if ($approval->decided_at)
                                <p class="text-xs text-gray-500">{{ $approval->approver?->name }} · {{ $approval->decided_at->timezone('Asia/Jakarta')->translatedFormat('j M Y H.i') }}</p>
                            @endif
                            @if ($approval->note)<p class="text-xs text-gray-600">“{{ $approval->note }}”</p>@endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        @if ($booking->handover)
            <section class="rd-card p-5 md:col-span-2">
                <h2 class="font-semibold text-ink">Serah-terima</h2>
                <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-gray-500">Diambil</dt><dd>{{ $booking->handover->checked_out_at->timezone('Asia/Jakarta')->translatedFormat('j M Y H.i') }}</dd></div>
                    <div><dt class="text-gray-500">Dikembalikan</dt><dd>{{ $booking->handover->checked_in_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y H.i') ?? 'Belum' }}</dd></div>
                    @if ($booking->handover->late_minutes > 0)
                        <div><dt class="text-gray-500">Keterlambatan</dt><dd class="text-red-700">{{ $booking->handover->late_minutes }} menit</dd></div>
                    @endif
                    @if ($booking->handover->is_damaged)
                        <div><dt class="text-gray-500">Kerusakan</dt><dd class="text-red-700">{{ $booking->handover->damage_note }}</dd></div>
                    @endif
                </dl>
                @foreach ($booking->penaltyPoints as $penalty)
                    <p class="mt-2 text-sm text-red-700">+{{ $penalty->points }} poin sanksi: {{ $penalty->reason->label() }}</p>
                @endforeach
            </section>
        @endif
    </div>

    @if ($booking->status->isCancellable())
        <form method="POST" action="{{ route('bookings.cancel', $booking) }}" class="mt-6" x-data
              x-on:submit="if (! confirm('Batalkan pengajuan ini? Slot akan dilepas untuk antrean berikutnya.')) $event.preventDefault()">
            @csrf
            <button type="submit" class="rd-btn-outline text-red-700">Batalkan pengajuan</button>
        </form>
    @endif
</div>
@endsection
