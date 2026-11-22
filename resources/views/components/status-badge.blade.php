@props(['status'])

@php
    $statusValue = is_object($status) ? $status->value : $status;
    $label = is_object($status) && method_exists($status, 'getLabel') 
        ? $status->getLabel() 
        : match($statusValue) {
            'pending_payment' => 'Menunggu Pembayaran',
            'awaiting_verification' => 'Menunggu Verifikasi',
            'confirmed' => 'Terkonfirmasi',
            'active' => 'Sedang Berjalan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $statusValue)),
        };

    $classes = match($statusValue) {
        'pending_payment' => 'bg-amber-100 text-amber-800 border-amber-300',
        'awaiting_verification' => 'bg-sky-100 text-sky-800 border-sky-300',
        'confirmed' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
        'active' => 'bg-emerald-100 text-emerald-800 border-emerald-300 animate-pulse',
        'completed' => 'bg-slate-100 text-slate-800 border-slate-300',
        'cancelled' => 'bg-rose-100 text-rose-800 border-rose-300',
        default => 'bg-slate-100 text-slate-800 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border $classes"]) }}>
    {{ $label }}
</span>
