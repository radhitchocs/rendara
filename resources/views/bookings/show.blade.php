@extends('layouts.app')

@section('title', $booking->code.' — SIPinjam FIK')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
    <a href="{{ route('bookings.index') }}" class="text-[15px] font-semibold text-gray-700 underline underline-offset-4 hover:text-ink">&larr; Pengajuan saya</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-3 border-b-[3px] border-ink pb-5">
        <div>
            <p class="font-mono text-sm font-semibold text-gray-700">{{ $booking->code }}</p>
            <h1 class="text-[28px] font-extrabold leading-tight text-ink">{{ $booking->purpose }}</h1>
            <p class="mt-1 text-[16px] tabular-nums text-gray-900">{{ $booking->periodLabel() }} · {{ $booking->participants }} peserta</p>
        </div>
        <x-booking-status :status="$booking->status" class="text-[15px]" />
    </div>

    @if ($booking->waitlist?->status === 'menunggu')
        <p class="mt-5 border-l-4 border-amber-700 bg-amber-50 px-4 py-3 text-[15px] text-amber-950">
            Anda di <strong>daftar tunggu</strong>. Bila pemakaian lain pada jam ini dibatalkan atau ditolak, pengajuan ini otomatis naik menjadi "Menunggu persetujuan".
        </p>
    @endif

    <div class="mt-8 grid gap-10 md:grid-cols-[minmax(0,1fr)_20rem]">
        <section aria-labelledby="steps-title">
            <h2 id="steps-title" class="text-lg font-extrabold text-ink">Tahapan</h2>
            <x-booking-steps :booking="$booking" class="mt-4" />
        </section>

        <div class="space-y-8">
            <section aria-labelledby="items-title">
                <h2 id="items-title" class="text-lg font-extrabold text-ink">Yang dipinjam</h2>
                <ul class="mt-3 divide-y divide-gray-300 border-y border-gray-300 text-[15px]">
                    @foreach ($booking->items as $item)
                        <li class="flex justify-between gap-3 py-2"><span class="font-semibold text-ink">{{ $item->label() }}</span><span class="text-gray-700">{{ $item->item_type->label() }}</span></li>
                    @endforeach
                </ul>
                <p class="mt-2 text-[15px] text-gray-800">Pengelola: <strong>{{ $booking->unit->name }}</strong></p>
            </section>

            @if ($booking->handover)
                <section aria-labelledby="handover-title">
                    <h2 id="handover-title" class="text-lg font-extrabold text-ink">Serah-terima</h2>
                    <dl class="mt-3 grid grid-cols-[8rem_1fr] gap-x-3 gap-y-1.5 text-[15px] tabular-nums">
                        <dt class="font-semibold text-gray-700">Diambil</dt><dd>{{ $booking->handover->checked_out_at->timezone('Asia/Jakarta')->translatedFormat('j M Y H.i') }}</dd>
                        <dt class="font-semibold text-gray-700">Dikembalikan</dt><dd>{{ $booking->handover->checked_in_at?->timezone('Asia/Jakarta')->translatedFormat('j M Y H.i') ?? 'Belum' }}</dd>
                        @if ($booking->handover->late_minutes > 0)
                            <dt class="font-semibold text-gray-700">Terlambat</dt><dd class="font-bold text-red-800">{{ $booking->handover->late_minutes }} menit</dd>
                        @endif
                        @if ($booking->handover->is_damaged)
                            <dt class="font-semibold text-gray-700">Kerusakan</dt><dd class="font-bold text-red-800">{{ $booking->handover->damage_note }}</dd>
                        @endif
                    </dl>
                    @foreach ($booking->penaltyPoints as $penalty)
                        <p class="mt-2 text-[15px] font-bold text-red-800">+{{ $penalty->points }} poin sanksi: {{ $penalty->reason->label() }}</p>
                    @endforeach
                </section>
            @endif

            @if ($booking->status->isCancellable())
                <x-ui.confirm :action="route('bookings.cancel', $booking)" title="Batalkan pengajuan ini?"
                              trigger-label="Batalkan pengajuan" trigger-class="rd-btn-outline w-full border-red-700 text-red-800 hover:bg-red-50"
                              confirm-label="Ya, batalkan" cancel-label="Tidak jadi" danger>
                    Slot {{ $booking->periodLabel() }} akan dilepas dan diberikan ke antrean berikutnya. Tindakan ini tidak bisa diurungkan.
                </x-ui.confirm>
            @endif
        </div>
    </div>
</div>
@endsection
