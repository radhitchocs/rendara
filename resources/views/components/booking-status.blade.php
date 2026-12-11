@props(['status'])
@php
    $classes = match ($status) {
        \App\Enums\BookingStatus::Diajukan, \App\Enums\BookingStatus::Disetujui1 => 'border-2 border-dashed border-amber-800 bg-amber-300 text-amber-950',
        \App\Enums\BookingStatus::Disetujui => 'bg-ink text-white',
        \App\Enums\BookingStatus::Dipinjam => 'bg-brand text-white',
        \App\Enums\BookingStatus::Selesai => 'border-2 border-green-700 bg-white text-green-800',
        \App\Enums\BookingStatus::Ditolak, \App\Enums\BookingStatus::Terlambat => 'bg-red-800 text-white',
        default => 'bg-gray-200 text-gray-800',
    };
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center rounded px-2.5 py-0.5 text-sm font-bold {$classes}"]) }}>{{ $status->label() }}</span>
