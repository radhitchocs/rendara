@extends('layouts.app')

@section('title', 'Pengajuan Saya — SIPinjam FIK')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-ink sm:text-3xl">Pengajuan saya</h1>
            <p class="text-sm text-gray-600">{{ $user->name }} · {{ $user->role->label() }}</p>
        </div>
        <a href="{{ route('bookings.create') }}" class="rd-btn-primary"><x-lucide name="clipboard-list" /> Ajukan baru</a>
    </div>

    <div class="mt-6 grid gap-3 sm:grid-cols-2">
        <div @class(['rounded-2xl border p-4', 'border-red-200 bg-red-50' => $user->isBlocked()])>
            <p class="text-xs font-medium text-gray-500">Poin sanksi (90 hari terakhir)</p>
            <p class="mt-1 text-2xl font-bold {{ $points >= 10 ? 'text-red-700' : 'text-ink' }}">{{ $points }} <span class="text-sm font-medium text-gray-500">/ 10</span></p>
            @if ($user->isBlocked())
                <p class="mt-1 text-sm text-red-800">Diblokir sampai {{ $user->blocked_until->timezone('Asia/Jakarta')->translatedFormat('j F Y H.i') }}.</p>
            @else
                <p class="mt-1 text-xs text-gray-500">Terlambat +3, rusak +5. Mencapai 10 poin = diblokir 30 hari.</p>
            @endif
        </div>
        <div class="rounded-2xl border p-4">
            <p class="text-xs font-medium text-gray-500">Status akun</p>
            <p class="mt-1 text-2xl font-bold {{ $user->isBlocked() ? 'text-red-700' : 'text-green-700' }}">{{ $user->isBlocked() ? 'Diblokir' : 'Aktif' }}</p>
        </div>
    </div>

    <div class="mt-6 space-y-3">
        @forelse ($bookings as $booking)
            <a href="{{ route('bookings.show', $booking) }}" class="block rounded-2xl border bg-white p-4 transition hover:border-gray-400">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold text-ink">{{ $booking->purpose }}</p>
                        <p class="text-sm text-gray-600">{{ $booking->periodLabel() }}</p>
                    </div>
                    <x-booking-status :status="$booking->status" />
                </div>
                <p class="mt-2 text-sm text-gray-600">{{ $booking->itemsSummary() }} · {{ $booking->unit->name }}</p>
                <p class="mt-1 font-mono text-xs text-gray-400">{{ $booking->code }}@if ($booking->waitlist?->status === 'menunggu') · dalam daftar tunggu @endif</p>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed p-8 text-center text-sm text-gray-500">
                Belum ada pengajuan. <a href="{{ route('home') }}#denah" class="font-medium text-brand hover:underline">Cek denah</a> untuk mencari ruang kosong.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $bookings->links() }}</div>
</div>
@endsection
