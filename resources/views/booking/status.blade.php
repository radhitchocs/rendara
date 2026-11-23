@extends('layouts.app')

@section('title', 'Cek Status Pemesanan Rental Mobil - Rendara')
@section('meta_description', 'Pantau status pemesanan rental mobil Rendara secara real-time dengan memasukkan kode booking dan nomor WhatsApp / HP Anda.')

@section('content')
<div class="bg-slate-900 text-white py-12 border-b border-slate-800">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Tracking Reservasi</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-1">Cek Status Pemesanan</h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-1">
            Pantau status verifikasi pembayaran, konfirmasi armada, hingga pengembalian unit mobil Anda.
        </p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">

    <!-- Search Form Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <form action="{{ route('booking.status.check') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-5 gap-4 items-end">
            @csrf

            <!-- Kode Booking -->
            <div class="sm:col-span-2">
                <label for="booking_code" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    Kode Booking <span class="text-rose-500">*</span>
                </label>
                <input type="text" 
                       id="booking_code" 
                       name="booking_code" 
                       value="{{ old('booking_code', $searchBookingCode ?? '') }}"
                       placeholder="Contoh: RND-ABC12345"
                       class="w-full px-4 py-2.5 rounded-xl border @error('booking_code') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 font-mono uppercase" 
                       required>
                @error('booking_code')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- No. Telepon -->
            <div class="sm:col-span-2">
                <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                    Nomor WhatsApp / HP <span class="text-rose-500">*</span>
                </label>
                <input type="tel" 
                       id="phone" 
                       name="phone" 
                       value="{{ old('phone', $searchPhone ?? '') }}"
                       placeholder="Nomor saat pendaftaran"
                       class="w-full px-4 py-2.5 rounded-xl border @error('phone') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                       required>
                @error('phone')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tombol Cari -->
            <div class="sm:col-span-1">
                <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl font-bold text-sm bg-amber-500 hover:bg-amber-400 text-slate-950 shadow-md transition-all active:scale-95">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Lacak</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Search Result Section -->
    @if($searched)
        @if($rental)
            <div class="space-y-8">
                <!-- Result Header Card -->
                <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Kode Booking</span>
                            <div class="text-2xl sm:text-3xl font-black font-mono text-slate-900 mt-0.5">{{ $rental->booking_code }}</div>
                            <p class="text-xs text-slate-500 mt-1">Dibuat pada {{ $rental->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</p>
                        </div>
                        <div>
                            <x-status-badge :status="$rental->status" class="text-sm px-3.5 py-1.5" />
                        </div>
                    </div>

                    <!-- Progress Stepper (Except if cancelled) -->
                    @if($rental->status->value !== 'cancelled')
                        @php
                            $stepIndex = match($rental->status->value) {
                                'pending_payment' => 1,
                                'awaiting_verification' => 2,
                                'confirmed' => 3,
                                'active' => 4,
                                'completed' => 5,
                                default => 1,
                            };
                        @endphp
                        <div class="pt-8 pb-4">
                            <div class="grid grid-cols-5 gap-2 text-center text-xs">
                                <!-- Step 1 -->
                                <div class="flex flex-col items-center">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold {{ $stepIndex >= 1 ? 'bg-amber-500 text-slate-950 ring-4 ring-amber-100' : 'bg-slate-200 text-slate-500' }}">
                                        1
                                    </div>
                                    <span class="font-semibold mt-2 text-slate-800 hidden sm:block">Pemesanan</span>
                                    <span class="text-[10px] text-slate-500 hidden sm:block">Pending</span>
                                </div>

                                <!-- Step 2 -->
                                <div class="flex flex-col items-center">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold {{ $stepIndex >= 2 ? 'bg-amber-500 text-slate-950 ring-4 ring-amber-100' : 'bg-slate-200 text-slate-500' }}">
                                        2
                                    </div>
                                    <span class="font-semibold mt-2 text-slate-800 hidden sm:block">Verifikasi</span>
                                    <span class="text-[10px] text-slate-500 hidden sm:block">Cek Bukti</span>
                                </div>

                                <!-- Step 3 -->
                                <div class="flex flex-col items-center">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold {{ $stepIndex >= 3 ? 'bg-amber-500 text-slate-950 ring-4 ring-amber-100' : 'bg-slate-200 text-slate-500' }}">
                                        3
                                    </div>
                                    <span class="font-semibold mt-2 text-slate-800 hidden sm:block">Terkonfirmasi</span>
                                    <span class="text-[10px] text-slate-500 hidden sm:block">Unit Siap</span>
                                </div>

                                <!-- Step 4 -->
                                <div class="flex flex-col items-center">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold {{ $stepIndex >= 4 ? 'bg-amber-500 text-slate-950 ring-4 ring-amber-100' : 'bg-slate-200 text-slate-500' }}">
                                        4
                                    </div>
                                    <span class="font-semibold mt-2 text-slate-800 hidden sm:block">Berjalan</span>
                                    <span class="text-[10px] text-slate-500 hidden sm:block">Mulai Sewa</span>
                                </div>

                                <!-- Step 5 -->
                                <div class="flex flex-col items-center">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold {{ $stepIndex >= 5 ? 'bg-emerald-500 text-white ring-4 ring-emerald-100' : 'bg-slate-200 text-slate-500' }}">
                                        5
                                    </div>
                                    <span class="font-semibold mt-2 text-slate-800 hidden sm:block">Selesai</span>
                                    <span class="text-[10px] text-slate-500 hidden sm:block">Unit Kembali</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="pt-6">
                            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                                <strong>Status Pemesanan:</strong> Pemesanan ini telah dibatalkan atau masa pembayaran telah kedaluwarsa.
                            </div>
                        </div>
                    @endif

                    <!-- Detail Rental Grid -->
                    <div class="pt-6 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs text-slate-600">
                        <div class="space-y-3">
                            <h3 class="font-bold uppercase tracking-wider text-slate-900 text-[11px]">Data Unit & Layanan</h3>
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Unit Kendaraan:</span>
                                    <strong class="text-slate-900">{{ $rental->vehicle->brand }} {{ $rental->vehicle->model }} ({{ $rental->vehicle->plate_number }})</strong>
                                </div>
                                @if($rental->vehicle->partner)
                                    <div class="flex justify-between items-center">
                                        <span class="text-slate-500">Mitra Rental:</span>
                                        <div class="text-right">
                                            <a href="{{ route('partners.show', $rental->vehicle->partner->slug) }}" class="font-bold text-amber-600 hover:underline">
                                                {{ $rental->vehicle->partner->name }}
                                            </a>
                                            <span class="block text-[10px] text-slate-400">{{ $rental->vehicle->partner->phone }}</span>
                                        </div>
                                    </div>
                                @endif
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Transmisi:</span>
                                    <span class="capitalize text-slate-800">{{ $rental->vehicle->transmission->getLabel() }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Layanan Sopir:</span>
                                    <span class="text-slate-800 font-medium">{{ $rental->driver ? $rental->driver->name : 'Lepas Kunci (Tanpa Sopir)' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Penyewa:</span>
                                    <span class="text-slate-800 font-medium">{{ $rental->customer->name }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h3 class="font-bold uppercase tracking-wider text-slate-900 text-[11px]">Jadwal & Waktu Sewa</h3>
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Tgl Mulai:</span>
                                    <span class="text-slate-900 font-medium">{{ $rental->start_date->format('d M Y') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Tgl Selesai:</span>
                                    <span class="text-slate-900 font-medium">{{ $rental->end_date->format('d M Y') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Waktu Pengembalian:</span>
                                    <span class="text-slate-900 font-medium">{{ $rental->returned_at ? $rental->returned_at->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i') . ' WIB' : 'Belum Dikembalikan' }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Total Biaya Pokok:</span>
                                    <strong class="text-sm font-bold text-slate-900">Rp {{ number_format($rental->total_amount, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Link to Payment if pending -->
                    @if($rental->status->value === 'pending_payment')
                        <div class="mt-6 pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <span class="text-xs text-amber-700 font-medium">
                                Menunggu pembayaran dan unggah bukti transfer.
                            </span>
                            <a href="{{ route('booking.payment', $rental->booking_code) }}" class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-xs shadow-md transition-all">
                                Buka Halaman Instruksi Pembayaran &rarr;
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Riwayat Pembayaran & Denda -->
                <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">
                    <h3 class="text-base font-bold text-slate-900">Riwayat Pembayaran & Denda</h3>

                    <!-- Payments Table -->
                    <div>
                        <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2 block">Catatan Pembayaran</span>
                        @if($rental->payments->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border border-slate-100 rounded-xl overflow-hidden">
                                    <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-100">
                                        <tr>
                                            <th class="p-3">Tanggal</th>
                                            <th class="p-3">Pengirim</th>
                                            <th class="p-3">Nominal</th>
                                            <th class="p-3">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach($rental->payments as $payment)
                                            <tr>
                                                <td class="p-3 text-slate-500">{{ $payment->created_at->format('d M Y H:i') }}</td>
                                                <td class="p-3 font-medium text-slate-800">{{ $payment->sender_name }}</td>
                                                <td class="p-3 font-mono font-bold text-slate-900">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                                                <td class="p-3">
                                                    @if($payment->status->value === 'verified')
                                                        <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-100 text-emerald-800">Terverifikasi</span>
                                                    @elseif($payment->status->value === 'rejected')
                                                        <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-100 text-rose-800">Ditolak: {{ $payment->rejection_note }}</span>
                                                    @else
                                                        <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-100 text-amber-800">Menunggu Verifikasi</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-xs text-slate-400 italic">Belum ada bukti pembayaran yang diunggah.</p>
                        @endif
                    </div>

                    <!-- Penalties Table if any -->
                    @if($rental->penalties->count() > 0)
                        <div class="pt-4 border-t border-slate-100">
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider mb-2 block">Denda / Biaya Tambahan</span>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border border-rose-100 rounded-xl overflow-hidden bg-rose-50/30">
                                    <thead class="bg-rose-50 text-rose-900 font-bold border-b border-rose-100">
                                        <tr>
                                            <th class="p-3">Jenis Denda</th>
                                            <th class="p-3">Nominal</th>
                                            <th class="p-3">Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-rose-100">
                                        @foreach($rental->penalties as $penalty)
                                            <tr>
                                                <td class="p-3 font-semibold text-rose-900 capitalize">{{ $penalty->type->getLabel() }}</td>
                                                <td class="p-3 font-mono font-bold text-rose-700">Rp {{ number_format($penalty->amount, 0, ',', '.') }}</td>
                                                <td class="p-3 text-slate-600">{{ $penalty->notes ?? '-' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @else
            <!-- Not Found State -->
            <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center max-w-lg mx-auto shadow-sm">
                <div class="w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-4">
                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-1">Pesanan Tidak Ditemukan</h3>
                <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                    Kombinasi kode booking <span class="font-mono font-bold text-slate-800">"{{ $searchBookingCode }}"</span> dan nomor telepon tersebut tidak cocok dengan data kami. Mohon pastikan kode dan nomor yang Anda masukkan sudah benar.
                </p>
                <a href="https://wa.me/{{ config('rendara.contact.whatsapp') }}?text={{ urlencode('Halo Rendara, saya kesulitan menemukan pemesanan dengan kode ' . $searchBookingCode) }}" 
                   target="_blank" 
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-emerald-500 hover:bg-emerald-600 text-white shadow-sm transition-colors">
                    <span>Bantuan CS via WhatsApp</span>
                </a>
            </div>
        @endif
    @endif

</div>
@endsection
