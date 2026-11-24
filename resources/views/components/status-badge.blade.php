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
        'pending_payment' => 'bg-gray-100 text-gray-900 border-gray-200',
        'awaiting_verification' => 'bg-blue-100 text-blue-800 border-blue-300',
        'confirmed' => 'bg-indigo-100 text-indigo-800 border-indigo-300',
        'active' => 'bg-green-100 text-green-800 border-green-300 animate-pulse',
        'completed' => 'bg-gray-100 text-gray-800 border-gray-300',
        'cancelled' => 'bg-red-100 text-red-800 border-red-300',
        default => 'bg-gray-100 text-gray-800 border-gray-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border $classes"]) }}>
    {{ $label }}
</span>
