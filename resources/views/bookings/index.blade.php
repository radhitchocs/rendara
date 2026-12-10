@extends('layouts.app')

@section('title', 'Pengajuan Saya — SIPinjam FIK')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
    <div class="flex flex-wrap items-end justify-between gap-3 border-b-[3px] border-ink pb-5">
        <div>
            <h1 class="text-[30px] font-extrabold leading-tight text-ink">Pengajuan saya</h1>
            <p class="mt-1 text-[15px] font-semibold text-brand">{{ $user->name }} · {{ $user->role->label() }}</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="rd-btn-primary">Ajukan baru</a>
    </div>

    <dl class="mt-5 grid gap-x-10 gap-y-3 text-[15px] sm:grid-cols-2">
        <div>
            <dt class="font-semibold text-gray-700">Poin sanksi (90 hari)</dt>
            <dd class="mt-0.5 text-[26px] font-extrabold tabular-nums {{ $points >= 10 ? 'text-red-800' : 'text-ink' }}">{{ $points }} <span class="text-[15px] font-semibold text-gray-700">/ 10</span></dd>
            <dd class="text-gray-800">Terlambat +3, rusak +5. 10 poin = diblokir 30 hari.</dd>
        </div>
        <div>
            <dt class="font-semibold text-gray-700">Status akun</dt>
            <dd class="mt-0.5 text-[26px] font-extrabold {{ $user->isBlocked() ? 'text-red-800' : 'text-green-800' }}">{{ $user->isBlocked() ? 'Diblokir' : 'Aktif' }}</dd>
            @if ($user->isBlocked())
                <dd class="text-red-900">Sampai {{ $user->blocked_until->timezone('Asia/Jakarta')->translatedFormat('j F Y H.i') }}.</dd>
            @endif
        </div>
    </dl>

    <ul class="mt-8 divide-y divide-gray-300 border-y border-gray-300">
        @forelse ($bookings as $booking)
            <li>
                <a href="{{ route('bookings.show', $booking) }}" class="grid gap-x-6 gap-y-1 px-1 py-4 hover:bg-gray-50 sm:grid-cols-[minmax(0,1fr)_auto]">
                    <div>
                        <p class="text-[17px] font-bold text-ink">{{ $booking->purpose }}</p>
                        <p class="text-[15px] tabular-nums text-gray-900">{{ $booking->periodLabel() }}</p>
                        <p class="text-[15px] text-gray-700">{{ $booking->itemsSummary() }} · {{ $booking->unit->name }}</p>
                    </div>
                    <div class="flex flex-row-reverse items-center justify-end gap-3 sm:flex-col sm:items-end">
                        <x-booking-status :status="$booking->status" />
                        <span class="font-mono text-sm text-gray-700">{{ $booking->code }}@if ($booking->waitlist?->status === 'menunggu') · daftar tunggu @endif</span>
                    </div>
                </a>
            </li>
        @empty
            <li class="py-10 text-center text-[16px] text-gray-800">
                Belum ada pengajuan. <a href="{{ route('home') }}" class="font-bold text-brand underline underline-offset-4">Cek denah</a> untuk mencari ruang kosong.
            </li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $bookings->links() }}</div>
</div>
@endsection
