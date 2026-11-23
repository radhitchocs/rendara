@extends('layouts.app')

@section('title', "Instruksi Pembayaran - Booking #{$rental->booking_code}")
@section('meta_description', "Instruksi pembayaran resmi rental mobil Rendara untuk kode pemesanan {$rental->booking_code}.")

@section('content')
<div class="bg-slate-900 text-white py-10 border-b border-slate-800">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Instruksi Pembayaran</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold mt-1">Selesaikan Pembayaran Anda</h1>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">
                    Silakan transfer manual dan unggah bukti pembayaran di bawah ini.
                </p>
            </div>
            <div>
                <x-status-badge :status="$rental->status" class="text-sm px-3.5 py-1.5" />
            </div>
        </div>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8" x-data="{ copied: false, copiedBank: false }">

    <!-- Rejection Banner if any -->
    @if($latestPayment && $latestPayment->status->value === 'rejected' && $rental->status->value === 'pending_payment')
        <div class="p-5 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900">
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-amber-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div>
                    <h3 class="font-bold text-sm text-amber-950">Bukti Transfer Sebelumnya Ditolak</h3>
                    <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                        Catatan Admin: <span class="font-semibold text-amber-950">"{{ $latestPayment->rejection_note }}"</span>
                    </p>
                    <p class="text-xs text-amber-700 mt-1">
                        Silakan periksa kembali kejelasan struk/mutasi Anda dan lakukan upload ulang di formulir bawah.
                    </p>
                </div>
            </div>
        </div>
    @endif

    <!-- Booking Code & Expiry Card -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 items-center border-b border-slate-100 pb-6">
            <div>
                <span class="text-xs uppercase font-bold text-slate-400 tracking-wider">Kode Pemesanan Anda:</span>
                <div class="flex items-center gap-3 mt-1">
                    <span class="text-2xl sm:text-3xl font-black font-mono text-slate-900 tracking-wider">{{ $rental->booking_code }}</span>
                    <button @click="navigator.clipboard.writeText('{{ $rental->booking_code }}'); copied = true; setTimeout(() => copied = false, 2000)" 
                            type="button" 
                            class="p-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors"
                            title="Salin Kode Booking">
                        <svg x-show="!copied" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/></svg>
                        <svg x-show="copied" class="w-5 h-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    </button>
                    <span x-show="copied" class="text-xs text-emerald-600 font-semibold" style="display: none;">Tersalin!</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">Simpan kode ini untuk mengecek status pesanan kapan saja.</p>
            </div>

            <div class="sm:text-right">
                <span class="text-xs uppercase font-bold text-slate-400 tracking-wider">Batas Waktu Pembayaran:</span>
                <div class="text-base sm:text-lg font-bold text-rose-600 mt-1 flex items-center sm:justify-end gap-2">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ $rental->expires_at ? $rental->expires_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB' : '24 Jam' }}</span>
                </div>
                <p class="text-xs text-slate-500 mt-1">Pesanan otomatis dibatalkan jika melewati batas waktu.</p>
            </div>
        </div>

        <!-- Rental Details Table -->
        <div class="pt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs text-slate-600">
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-slate-400">Kendaraan:</span>
                    <strong class="text-slate-800">{{ $rental->vehicle->brand }} {{ $rental->vehicle->model }} ({{ $rental->vehicle->plate_number }})</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Penyewa:</span>
                    <span class="text-slate-800 font-medium">{{ $rental->customer->name }} ({{ $rental->customer->phone }})</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Layanan Sopir:</span>
                    <span class="text-slate-800 font-medium">{{ $rental->driver ? $rental->driver->name : 'Tanpa Sopir (Lepas Kunci)' }}</span>
                </div>
            </div>
            <div class="space-y-2">
                <div class="flex justify-between">
                    <span class="text-slate-400">Tanggal Sewa:</span>
                    <span class="text-slate-800 font-medium">{{ $rental->start_date->format('d M Y') }} s/d {{ $rental->end_date->format('d M Y') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Total Durasi:</span>
                    <span class="text-slate-800 font-medium">{{ $rental->start_date->diffInDays($rental->end_date) + 1 }} Hari</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Total Biaya:</span>
                    <strong class="text-sm text-slate-900 font-black">Rp {{ number_format($rental->total_amount, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Official Bank Card -->
    <div class="bg-gradient-to-br from-slate-900 to-slate-950 text-white rounded-3xl p-6 sm:p-8 shadow-xl border border-slate-800">
        <div class="flex items-center justify-between mb-4">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Rekening Resmi Mitra Rental</span>
            <span class="text-xs text-slate-400 bg-slate-800 px-3 py-1 rounded-full">Transfer Langsung ke Mitra</span>
        </div>

        <div class="bg-slate-800/80 border border-slate-700/80 rounded-2xl p-5 sm:p-6 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    @if(isset($partner) && $partner)
                        <span class="text-[11px] text-amber-400 font-bold block mb-1">Mitra: {{ $partner->name }}</span>
                    @endif
                    <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ $bank['name'] }}</span>
                    <div class="flex items-center gap-3 mt-1">
                        <span class="text-2xl sm:text-3xl font-mono font-black text-amber-400 tracking-wider">{{ $bank['account_number'] }}</span>
                        <button @click="navigator.clipboard.writeText('{{ $bank['account_number'] }}'); copiedBank = true; setTimeout(() => copiedBank = false, 2000)" 
                                type="button" 
                                class="px-3 py-1.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-xs font-semibold text-white transition-colors"
                                title="Salin Nomor Rekening">
                            <span x-show="!copiedBank">Salin</span>
                            <span x-show="copiedBank" class="text-emerald-400">Tersalin!</span>
                        </button>
                    </div>
                    <p class="text-xs text-slate-300 mt-1">Atas Nama: <strong class="text-white">{{ $bank['account_holder'] }}</strong></p>
                </div>
                <div class="sm:text-right border-t sm:border-t-0 pt-4 sm:pt-0 border-slate-700">
                    <span class="text-xs text-slate-400 uppercase font-semibold">Nominal Yang Harus Ditransfer:</span>
                    <div class="text-2xl sm:text-3xl font-black text-white mt-1">
                        Rp {{ number_format($rental->total_amount, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>

        <div class="text-xs text-slate-400 flex items-start gap-2">
            <svg class="w-4 h-4 text-amber-400 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>Pastikan Anda mentransfer sesuai dengan nominal tepat hingga rupiah terakhir agar proses verifikasi berlangsung cepat.</span>
        </div>
    </div>

    <!-- Upload Proof Form (If pending_payment) -->
    @if($rental->status->value === 'pending_payment')
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-lg font-bold text-slate-900 mb-2 flex items-center gap-2">
                <svg class="w-5 h-5 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Unggah Bukti Transfer
            </h2>
            <p class="text-xs text-slate-500 mb-6">
                Setelah melakukan transfer, mohon unggah foto struk ATM atau tangkapan layar m-Banking Anda.
            </p>

            <form action="{{ route('booking.upload-proof', $rental->booking_code) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <!-- Nama Pengirim -->
                    <div>
                        <label for="sender_name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Nama Pemilik Rekening Pengirim <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               id="sender_name" 
                               name="sender_name" 
                               value="{{ old('sender_name', $rental->customer->name) }}"
                               placeholder="Nama sesuai buku tabungan / m-Banking"
                               class="w-full px-4 py-3 rounded-xl border @error('sender_name') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                               required>
                        @error('sender_name')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nominal Ditransfer -->
                    <div>
                        <label for="amount" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Nominal Ditransfer (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <input type="number" 
                               id="amount" 
                               name="amount" 
                               value="{{ old('amount', (int)$rental->total_amount) }}"
                               min="1"
                               class="w-full px-4 py-3 rounded-xl border @error('amount') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 font-mono" 
                               required>
                        @error('amount')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- File Bukti -->
                    <div class="sm:col-span-2">
                        <label for="proof_file" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Foto Bukti Transfer (JPG, JPEG, PNG - Maks 2 MB) <span class="text-rose-500">*</span>
                        </label>
                        <input type="file" 
                               id="proof_file" 
                               name="proof_file" 
                               accept="image/jpeg,image/png,image/jpg"
                               class="w-full px-4 py-2.5 rounded-xl border @error('proof_file') border-rose-500 @else border-slate-300 @enderror text-sm file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-700 hover:file:bg-amber-100" 
                               required>
                        @error('proof_file')
                            <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <button type="submit" class="w-full flex items-center justify-center gap-2 py-3.5 px-6 rounded-xl font-bold text-sm bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 shadow-lg shadow-amber-500/25 transition-all active:scale-98">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                        <span>Kirim Bukti Pembayaran</span>
                    </button>
                </div>
            </form>
        </div>

    @elseif($rental->status->value === 'awaiting_verification')
        <div class="p-6 rounded-3xl bg-sky-50 border border-sky-200 text-sky-900">
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-sky-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div>
                    <h3 class="font-bold text-base text-sky-950">Bukti Transfer Sedang Diverifikasi Admin</h3>
                    <p class="text-xs sm:text-sm text-sky-800 mt-1 leading-relaxed">
                        Terima kasih! Bukti pembayaran Anda sudah masuk ke antrean verifikasi staf kami. Proses verifikasi biasanya memakan waktu 5-15 menit pada jam operasional (08.00 - 21.00 WIB).
                    </p>
                    <div class="mt-4 flex gap-3">
                        <a href="{{ route('booking.status') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-semibold text-xs shadow-sm">
                            <span>Pantau di Halaman Cek Booking</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    @elseif(in_array($rental->status->value, ['confirmed', 'active', 'completed']))
        <div class="p-6 rounded-3xl bg-emerald-50 border border-emerald-200 text-emerald-900">
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-emerald-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <div>
                    <h3 class="font-bold text-base text-emerald-950">Pembayaran Terverifikasi & Pemesanan Dikonfirmasi!</h3>
                    <p class="text-xs sm:text-sm text-emerald-800 mt-1 leading-relaxed">
                        Pemesanan Anda telah aktif dan unit mobil telah diamankan untuk tanggal {{ $rental->start_date->format('d M Y') }}. Silakan hubungi admin kami untuk koordinasi pengambilan kunci atau penjemputan sopir.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('booking.status') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs shadow-sm">
                            <span>Lihat Detail Status Reservasi</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    @elseif($rental->status->value === 'cancelled')
        <div class="p-6 rounded-3xl bg-rose-50 border border-rose-200 text-rose-900">
            <div class="flex items-start gap-3">
                <svg class="w-6 h-6 text-rose-600 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <div>
                    <h3 class="font-bold text-base text-rose-950">Pemesanan Ini Telah Dibatalkan</h3>
                    <p class="text-xs sm:text-sm text-rose-800 mt-1 leading-relaxed">
                        Slot kendaraan untuk pesanan ini telah dilepas. Anda dapat membuat pesanan baru melalui katalog armada kami.
                    </p>
                    <div class="mt-4">
                        <a href="{{ route('vehicles.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-sm">
                            <span>Cari Mobil Lain</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>
@endsection
