@props(['status'])
@php
    $classes = match ($status) {
        \App\Enums\BookingStatus::Diajukan, \App\Enums\BookingStatus::Disetujui1 => 'bg-amber-100 text-amber-800',
        \App\Enums\BookingStatus::Disetujui => 'bg-sky-100 text-sky-800',
        \App\Enums\BookingStatus::Dipinjam => 'bg-violet-100 text-violet-800',
        \App\Enums\BookingStatus::Selesai => 'bg-green-100 text-green-800',
        \App\Enums\BookingStatus::Ditolak, \App\Enums\BookingStatus::Terlambat => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {$classes}"]) }}>{{ $status->label() }}</span>
