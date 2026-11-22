@extends('layouts.app')

@section('title', 'Rendara - Sewa Mobil Aman, Nyaman, dan Terpercaya')
@section('meta_description', 'Layanan rental mobil terlengkap di Jabodetabek dengan opsi lepas kunci atau dengan sopir berpengalaman. Booking online instan, harga transparan tanpa biaya tersembunyi.')

@section('content')
<!-- Hero Section -->
<section class="relative bg-gradient-to-b from-slate-900 via-slate-900 to-slate-950 text-white overflow-hidden py-20 lg:py-28">
    <!-- Subtle Background Pattern -->
    <div class="absolute inset-0 opacity-10 bg-[radial-gradient(#f59e0b_1px,transparent_1px)] [background-size:24px_24px] pointer-events-none"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="text-center max-w-3xl mx-auto mb-12">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 border border-amber-500/20 mb-4">
                <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                Rental Mobil No. 1 Pilihan Keluarga & Bisnis
            </span>
            <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight leading-tight mb-6">
                Jelajahi Setiap Perjalanan dengan <span class="text-amber-400">Kenyamanan Maksimal</span>
            </h1>
            <p class="text-base sm:text-lg text-slate-300 leading-relaxed">
                Temukan armada mobil prima untuk kebutuhan harian, liburan, hingga dinas kantor. Pilihan lepas kunci maupun sopir berpengalaman dengan jaminan harga transparan.
            </p>
        </div>

        <!-- Quick Booking Search Card -->
        <div class="max-w-4xl mx-auto bg-white/95 backdrop-blur-xl p-6 sm:p-8 rounded-3xl shadow-2xl border border-white/20 text-slate-900">
            <form action="{{ route('vehicles.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <!-- Tanggal Mulai -->
                <div>
                    <label for="hero_start_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Tanggal Mulai
                    </label>
                    <input type="date" 
                           id="hero_start_date" 
                           name="start_date" 
                           value="{{ date('Y-m-d') }}"
                           min="{{ date('Y-m-d') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 font-medium">
                </div>

                <!-- Tanggal Selesai -->
                <div>
                    <label for="hero_end_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Tanggal Selesai
                    </label>
                    <input type="date" 
                           id="hero_end_date" 
                           name="end_date" 
                           value="{{ date('Y-m-d', strtotime('+1 day')) }}"
                           min="{{ date('Y-m-d') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 font-medium">
                </div>

                <!-- Kategori Mobil -->
                <div>
                    <label for="hero_category" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Kategori Mobil
                    </label>
                    <select id="hero_category" name="category" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 text-slate-800 font-medium bg-white">
                        <option value="">Semua Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }} ({{ $category->vehicles_count }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Tombol Cari -->
                <div>
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-6 py-2.5 rounded-xl font-bold text-sm bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 shadow-lg shadow-amber-500/25 transition-all active:scale-95">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Cari Mobil</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- Keunggulan Section -->
<section class="py-16 sm:py-24 bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Mengapa Memilih Kami</span>
            <h2 class="text-3xl font-extrabold text-slate-900 mt-2 sm:text-4xl">Solusi Sewa Mobil Terpercaya Tanpa Ribet</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <!-- 1. Armada Terawat -->
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200/80 hover:border-amber-400 hover:shadow-lg transition-all">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center mb-5 font-bold">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Armada Prima & Bersih</h3>
                <p class="text-sm text-slate-600 leading-relaxed">Semua unit diservis berkala di bengkel resmi, dicek mekanik, dan dicuci higienis sebelum diserahkan ke pelanggan.</p>
            </div>

            <!-- 2. Harga Transparan -->
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200/80 hover:border-amber-400 hover:shadow-lg transition-all">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center mb-5 font-bold">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Harga Jujur & Transparan</h3>
                <p class="text-sm text-slate-600 leading-relaxed">Tarif harian jelas tanpa biaya tersembunyi. Dihitung otomatis oleh sistem terpusat berbasis durasi sewa.</p>
            </div>

            <!-- 3. Sopir Profesional -->
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200/80 hover:border-amber-400 hover:shadow-lg transition-all">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center mb-5 font-bold">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Opsi Sopir Berpengalaman</h3>
                <p class="text-sm text-slate-600 leading-relaxed">Pilihan sopir ramah, paham rute luar kota dan bebas stres macet, dengan tarif tetap harian yang terjangkau.</p>
            </div>

            <!-- 4. Booking Instan -->
            <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200/80 hover:border-amber-400 hover:shadow-lg transition-all">
                <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center mb-5 font-bold">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-2">Anti Bentrok Jadwal</h3>
                <p class="text-sm text-slate-600 leading-relaxed">Didukung database PostgreSQL tingkat lanjut yang menjamin slot mobil tidak pernah ganda (anti-double booking).</p>
            </div>
        </div>
    </div>
</section>

<!-- Armada Unggulan Section -->
<section class="py-16 sm:py-24 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-12 gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Pilihan Populer</span>
                <h2 class="text-3xl font-extrabold text-slate-900 mt-1">Armada Mobil Unggulan</h2>
                <p class="text-sm text-slate-600 mt-2">Pilihan kendaraan paling diminati pelanggan untuk perjalanan nyaman.</p>
            </div>
            <a href="{{ route('vehicles.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-amber-600 hover:text-amber-700">
                <span>Lihat Seluruh Armada ({{ $featuredVehicles->count() }}+)</span>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
            </a>
        </div>

        @if($featuredVehicles->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($featuredVehicles as $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" />
                @endforeach
            </div>
        @else
            <div class="text-center py-12 bg-white rounded-2xl border border-slate-200">
                <p class="text-slate-500 text-sm">Belum ada armada mobil yang ditampilkan.</p>
            </div>
        @endif
    </div>
</section>

<!-- Cara Sewa 4 Langkah -->
<section id="cara-sewa" class="py-16 sm:py-24 bg-white border-t border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-16">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Panduan Mudah</span>
            <h2 class="text-3xl font-extrabold text-slate-900 mt-2 sm:text-4xl">Cara Sewa Mobil dalam 4 Langkah</h2>
            <p class="text-sm text-slate-600 mt-2">Proses cepat tanpa verifikasi ribet, mobil langsung siap jalan.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-8 relative">
            <!-- Step 1 -->
            <div class="flex flex-col items-center text-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-900 text-amber-400 font-black text-xl flex items-center justify-center shadow-lg shadow-slate-900/10 mb-4 ring-8 ring-slate-100">
                    1
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">Pilih Mobil & Tanggal</h3>
                <p class="text-xs text-slate-600 leading-relaxed">Tentukan armada yang Anda sukai, tanggal sewa, dan tentukan opsi lepas kunci atau dengan sopir.</p>
            </div>

            <!-- Step 2 -->
            <div class="flex flex-col items-center text-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-900 text-amber-400 font-black text-xl flex items-center justify-center shadow-lg shadow-slate-900/10 mb-4 ring-8 ring-slate-100">
                    2
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">Isi Data Pelanggan</h3>
                <p class="text-xs text-slate-600 leading-relaxed">Lengkapi identitas diri (KTP/NIK & SIM untuk lepas kunci). Sistem langsung mengunci jadwal kendaraan.</p>
            </div>

            <!-- Step 3 -->
            <div class="flex flex-col items-center text-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-900 text-amber-400 font-black text-xl flex items-center justify-center shadow-lg shadow-slate-900/10 mb-4 ring-8 ring-slate-100">
                    3
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">Transfer & Upload Bukti</h3>
                <p class="text-xs text-slate-600 leading-relaxed">Lakukan transfer ke rekening resmi Rendara dan unggah foto bukti transfer di halaman pembayaran.</p>
            </div>

            <!-- Step 4 -->
            <div class="flex flex-col items-center text-center">
                <div class="w-14 h-14 rounded-2xl bg-slate-900 text-amber-400 font-black text-xl flex items-center justify-center shadow-lg shadow-slate-900/10 mb-4 ring-8 ring-slate-100">
                    4
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">Verifikasi & Siap Jalan</h3>
                <p class="text-xs text-slate-600 leading-relaxed">Admin memverifikasi bukti Anda, pesanan terkonfirmasi, dan mobil siap diambil atau diantarkan!</p>
            </div>
        </div>
    </div>
</section>

<!-- Info Harga & Opsi Sopir -->
<section class="py-16 bg-slate-900 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Transparan & Kompetitif</span>
                <h2 class="text-3xl font-extrabold text-white mt-2 mb-4">Tarif Terjangkau Mulai Rp 300.000 / Hari</h2>
                <p class="text-sm text-slate-300 leading-relaxed mb-6">
                    Kami menyediakan berbagai pilihan kelas armada dari City Car hemat bensin, MPV keluarga lega, hingga SUV tangguh untuk petualangan Anda. Tambahan sopir profesional mulai Rp 150.000/hari untuk kenyamanan maksimal Anda tanpa lelah menyetir.
                </p>
                <div class="flex flex-wrap gap-4 text-xs font-semibold">
                    <div class="flex items-center gap-2 bg-slate-800/80 px-3.5 py-2 rounded-xl border border-slate-700">
                        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                        City Car / Hatchback (mulai Rp 300.000)
                    </div>
                    <div class="flex items-center gap-2 bg-slate-800/80 px-3.5 py-2 rounded-xl border border-slate-700">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        MPV Keluarga 7-Seater (mulai Rp 400.000)
                    </div>
                    <div class="flex items-center gap-2 bg-slate-800/80 px-3.5 py-2 rounded-xl border border-slate-700">
                        <span class="w-2 h-2 rounded-full bg-sky-400"></span>
                        Sopir Profesional (+ Rp 150.000/hari)
                    </div>
                </div>
            </div>

            <div class="bg-slate-800/70 border border-slate-700 p-8 rounded-3xl backdrop-blur">
                <h3 class="text-lg font-bold text-white mb-4">Butuh Rekomendasi Unit?</h3>
                <p class="text-sm text-slate-300 mb-6">Tim admin kami siap membantu mencocokkan kapasitas dan kebutuhan perjalanan Anda selama di Jabodetabek dan sekitarnya.</p>
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="{{ route('vehicles.index') }}" class="px-5 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm text-center shadow-md transition-all">
                        Eksplor Katalog Armada
                    </a>
                    <a href="https://wa.me/{{ config('rendara.contact.whatsapp') }}" target="_blank" class="px-5 py-3 rounded-xl bg-slate-700 hover:bg-slate-600 text-white font-semibold text-sm text-center transition-all">
                        Tanya via WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Section with Alpine.js -->
<section id="faq" class="py-16 sm:py-24 bg-white" x-data="{ active: null }">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-600">Pertanyaan Umum</span>
            <h2 class="text-3xl font-extrabold text-slate-900 mt-2">Frequently Asked Questions</h2>
        </div>

        <div class="space-y-4">
            <!-- FAQ 1 -->
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <button @click="active = (active === 1 ? null : 1)" type="button" class="w-full flex items-center justify-between p-5 text-left bg-slate-50 hover:bg-slate-100/80 transition-colors">
                    <span class="font-bold text-slate-900 text-sm sm:text-base">Apa saja syarat sewa lepas kunci tanpa sopir?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180': active === 1 }" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="active === 1" x-collapse class="p-5 text-sm text-slate-600 border-t border-slate-200 bg-white leading-relaxed">
                    Untuk sewa lepas kunci, Anda wajib mengisi data KTP (NIK 16 digit), nomor SIM A yang masih berlaku, nomor WhatsApp aktif, serta alamat domisili. Dokumen fisik asli akan dicocokkan saat serah terima kunci.
                </div>
            </div>

            <!-- FAQ 2 -->
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <button @click="active = (active === 2 ? null : 2)" type="button" class="w-full flex items-center justify-between p-5 text-left bg-slate-50 hover:bg-slate-100/80 transition-colors">
                    <span class="font-bold text-slate-900 text-sm sm:text-base">Bagaimana cara pembayaran sewanya?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180': active === 2 }" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="active === 2" x-collapse class="p-5 text-sm text-slate-600 border-t border-slate-200 bg-white leading-relaxed">
                    Pembayaran dilakukan melalui transfer manual ke rekening bank resmi Rendara (BCA / Mandiri). Setelah transfer, Anda cukup mengunggah foto bukti transfer struk atau tangkapan layar m-Banking pada tautan instruksi pembayaran dalam batas waktu 24 jam.
                </div>
            </div>

            <!-- FAQ 3 -->
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <button @click="active = (active === 3 ? null : 3)" type="button" class="w-full flex items-center justify-between p-5 text-left bg-slate-50 hover:bg-slate-100/80 transition-colors">
                    <span class="font-bold text-slate-900 text-sm sm:text-base">Apakah tanggal yang saya pilih bisa bentrok dengan orang lain?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180': active === 3 }" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="active === 3" x-collapse class="p-5 text-sm text-slate-600 border-t border-slate-200 bg-white leading-relaxed">
                    Tidak bisa. Sistem Rendara dilindungi oleh database PostgreSQL tingkat lanjut dengan exclusion constraint. Jika dua orang mencoba menyewa unit dan rentang tanggal yang sama persis secara bersamaan, transaksi kedua akan otomatis ditolak secara aman oleh database.
                </div>
            </div>

            <!-- FAQ 4 -->
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <button @click="active = (active === 4 ? null : 4)" type="button" class="w-full flex items-center justify-between p-5 text-left bg-slate-50 hover:bg-slate-100/80 transition-colors">
                    <span class="font-bold text-slate-900 text-sm sm:text-base">Bagaimana jika saya terlambat mengembalikan mobil?</span>
                    <svg class="w-5 h-5 text-slate-500 transition-transform duration-200" :class="{ 'rotate-180': active === 4 }" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="active === 4" x-collapse class="p-5 text-sm text-slate-600 border-t border-slate-200 bg-white leading-relaxed">
                    Keterlambatan pengembalian unit dikenakan denda otomatis yang dihitung oleh sistem sebesar 150% dari tarif harian per hari keterlambatan. Mohon konfirmasi kepada kami bila membutuhkan perpanjangan sewa.
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-16 sm:py-20 bg-gradient-to-r from-amber-500 to-amber-600 text-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <h2 class="text-3xl sm:text-4xl font-black mb-4">Siap Memulai Perjalanan Anda Bersama Rendara?</h2>
        <p class="text-base sm:text-lg text-slate-900/90 max-w-2xl mx-auto mb-8 font-medium">
            Pesan sekarang secara online dalam hitungan menit. Armada bersih, proses cepat, dan garansi kenyamanan.
        </p>
        <div class="flex flex-col sm:flex-row justify-center gap-4">
            <a href="{{ route('booking.create') }}" class="px-8 py-3.5 rounded-xl bg-slate-950 hover:bg-slate-900 text-white font-bold text-sm shadow-xl transition-all active:scale-95">
                Sewa Mobil Sekarang
            </a>
            <a href="{{ route('vehicles.index') }}" class="px-8 py-3.5 rounded-xl bg-white hover:bg-slate-50 text-slate-900 font-bold text-sm shadow-md transition-all">
                Lihat Katalog Armada
            </a>
        </div>
    </div>
</section>
@endsection
