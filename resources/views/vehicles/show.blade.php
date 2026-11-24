@extends('layouts.app')

@section('title', "Sewa {$vehicle->brand} {$vehicle->model} - Rendara Rental Mobil")
@section('meta_description', "Sewa {$vehicle->brand} {$vehicle->model} ({$vehicle->year}) dengan tarif Rp " . number_format($vehicle->daily_rate, 0, ',', '.') . " / hari. Transmisi {$vehicle->transmission->getLabel()}, {$vehicle->seats} penumpang.")

@section('content')
<!-- Breadcrumbs -->
<div class="bg-gray-100 border-b border-gray-200 py-3">
    <div class="container mx-auto max-w-6xl px-6">
        <nav class="flex flex-wrap text-xs text-gray-500 gap-x-2 items-center -my-2">
            <a href="{{ route('home') }}" class="py-2 hover:text-gray-900">Beranda</a>
            <span>/</span>
            <a href="{{ route('vehicles.index') }}" class="py-2 hover:text-gray-900">Armada</a>
            <span>/</span>
            <span class="text-gray-800 font-semibold">{{ $vehicle->brand }} {{ $vehicle->model }}</span>
        </nav>
    </div>
</div>

<div class="container mx-auto max-w-6xl px-6 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
        <!-- Left: Image & Specs (2 cols) -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Main Photo Card -->
            <div class="rd-card overflow-hidden">
                <div class="p-3 pb-0">
                    <div class="relative aspect-video overflow-hidden rounded-2xl bg-gray-100 shadow-md">
                        <img src="{{ $vehicle->photo_path ? asset('storage/' . $vehicle->photo_path) : asset($vehicle->isMotorcycle() ? 'images/motorcycle-placeholder.svg' : 'images/car-placeholder.svg') }}"
                             alt="{{ $vehicle->brand }} {{ $vehicle->model }}"
                             class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
                        <div class="absolute top-4 left-4 flex gap-2">
                            <span class="rd-pill {{ $vehicle->isMotorcycle() ? 'bg-type-motorcycle' : 'bg-type-car' }}">
                                <x-lucide :name="$vehicle->isMotorcycle() ? 'motorbike' : 'car'" class="rotate-12" />
                                {{ $vehicle->isMotorcycle() ? 'Motor' : 'Mobil' }}
                            </span>
                            <span class="rd-pill bg-white">{{ $vehicle->category->name }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-6 sm:p-8">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-gray-100">
                        <div>
                            <h1 class="text-2xl sm:text-3xl font-bold text-gray-900">
                                {{ $vehicle->brand }} {{ $vehicle->model }}
                            </h1>
                            <p class="text-sm text-gray-500 mt-1">Plat Nomor: <span class="font-mono font-semibold text-gray-700">{{ $vehicle->plate_number }}</span></p>
                        </div>
                        <div class="text-left sm:text-right">
                            <span class="text-xs font-semibold uppercase tracking-wider text-gray-400">Tarif Sewa Harian</span>
                            <div class="text-2xl sm:text-3xl font-bold text-gray-900">
                                Rp {{ number_format($vehicle->daily_rate, 0, ',', '.') }}
                                <span class="text-xs font-normal text-gray-500">/hari</span>
                            </div>
                        </div>
                    </div>

                    <!-- Spesifikasi Grid -->
                    <div class="pt-6">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900 mb-4">Spesifikasi Utama Kendaraan</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                            <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100">
                                <span class="text-xs text-gray-400 font-medium">Tahun Rilis</span>
                                <p class="text-base font-bold text-gray-900 mt-0.5">{{ $vehicle->year }}</p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100">
                                <span class="text-xs text-gray-400 font-medium">Transmisi</span>
                                <p class="text-base font-bold text-gray-900 mt-0.5">{{ $vehicle->transmission->getLabel() }}</p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100">
                                <span class="text-xs text-gray-400 font-medium">Kapasitas Kursi</span>
                                <p class="text-base font-bold text-gray-900 mt-0.5">{{ $vehicle->seats }} Penumpang</p>
                            </div>
                            <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100">
                                <span class="text-xs text-gray-400 font-medium">Bahan Bakar</span>
                                <p class="text-base font-bold text-gray-900 mt-0.5">{{ $vehicle->fuel_type }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Deskripsi Unit -->
                    @if($vehicle->description)
                        <div class="pt-6 mt-6 border-t border-gray-100">
                            <h2 class="text-sm font-bold uppercase tracking-wider text-gray-900 mb-2">Deskripsi & Catatan Unit</h2>
                            <div class="text-sm text-gray-600 leading-relaxed space-y-2">
                                {{ $vehicle->description }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Syarat & Ketentuan Sewa -->
            <div class="rd-card p-6 sm:p-8">
                <h2 class="text-base font-bold text-gray-900 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Ketentuan Sewa Rendara
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs text-gray-600">
                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100">
                        <h3 class="font-bold text-gray-800 mb-1">Lepas Kunci (Tanpa Sopir)</h3>
                        <ul class="list-disc list-inside space-y-1">
                            <li>Wajib KTP (NIK 16 digit) & SIM A aktif.</li>
                            <li>Deposit atau jaminan identitas fisik saat serah terima.</li>
                            <li>Bahan bakar dikembalikan sesuai posisi awal.</li>
                        </ul>
                    </div>
                    <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100">
                        <h3 class="font-bold text-gray-800 mb-1">Dengan Sopir Rendara</h3>
                        <ul class="list-disc list-inside space-y-1">
                            <li>Cukup isi identitas KTP (tanpa perlu SIM).</li>
                            <li>Durasi operasional sopir hingga 12 jam/hari.</li>
                            <li>Bebas risiko lelah menyetir di jalanan macet.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Booking Action Sidebar (1 col) -->
        <div class="space-y-6">
            <!-- Partner Info Box -->
            @if($vehicle->partner)
                <div class="bg-white rounded-3xl border border-gray-200 p-6 shadow-sm">
                    <span class="text-xs font-medium text-gray-500 block mb-2">Penyedia Unit</span>
                    <div class="flex items-start gap-3">
                        <img src="{{ $vehicle->partner->logo_path ? asset('storage/' . $vehicle->partner->logo_path) : asset('images/partner-placeholder.svg') }}" 
                             alt="{{ $vehicle->partner->name }}" 
                             class="w-12 h-12 rounded-xl object-cover border border-gray-200 shrink-0 bg-white">
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-bold text-gray-900 truncate">{{ $vehicle->partner->name }}</h4>
                            <p class="text-xs text-gray-500 line-clamp-1 mt-0.5">{{ $vehicle->partner->address }}</p>
                            <span class="inline-block mt-1 text-xs font-medium px-2 py-0.5 rounded-md {{ $vehicle->partner->isOpenNow() ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                {{ $vehicle->partner->isOpenNow() ? 'Buka Sekarang' : 'Tutup' }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                        <a href="{{ route('partners.show', $vehicle->partner->slug) }}" class="py-2 -my-2 text-xs font-bold text-gray-900 hover:underline">
                            Lihat Profil Mitra &rarr;
                        </a>
                        <a href="https://wa.me/{{ $vehicle->partner->whatsapp }}" target="_blank" class="py-2 -my-2 text-xs font-semibold text-green-600 hover:text-green-700">
                            Chat WA Mitra
                        </a>
                    </div>
                </div>
            @endif

            <div class="sticky top-28 bg-white rounded-3xl border border-gray-200 p-6 shadow-xl">
                <h3 class="text-lg font-bold text-gray-900 mb-2">Booking Kendaraan Ini</h3>
                <p class="text-xs text-gray-500 mb-6">
                    Pesan langsung secara online, pilih tanggal pemakaian, dan sistem akan mengamankan jadwal unit untuk Anda.
                </p>

                <div class="bg-gray-50 p-4 rounded-2xl border border-gray-100 mb-6 space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Tarif {{ $vehicle->isMotorcycle() ? 'Motor' : 'Mobil' }}</span>
                        <span class="font-bold text-gray-900">Rp {{ number_format($vehicle->daily_rate, 0, ',', '.') }} / hari</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Layanan Sopir</span>
                        @if($vehicle->isMotorcycle())
                            <span class="text-gray-500 font-medium">Tidak Tersedia (Motor)</span>
                        @else
                            <span class="text-gray-700 font-medium">Tersedia (+ Tarif Sopir)</span>
                        @endif
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Jaminan Slot</span>
                        <span class="text-green-700 font-semibold">Tersedia (Anti-Double Booking)</span>
                    </div>
                </div>

                <a href="{{ route('booking.create', ['vehicle_id' => $vehicle->id]) }}" 
                   class="w-full flex items-center justify-center gap-2 py-3.5 px-4 rounded-full font-medium text-sm bg-black text-white hover:bg-gray-700 shadow-lg transition-all active:scale-95">
                    <span>Lanjutkan Pemesanan</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>

                <div class="mt-4 text-center">
                    <a href="https://wa.me/{{ config('rendara.contact.whatsapp') }}?text={{ urlencode('Halo Rendara, saya ingin menanyakan mobil ' . $vehicle->brand . ' ' . $vehicle->model) }}" 
                       target="_blank" 
                       class="inline-flex items-center gap-1.5 py-2 text-xs text-gray-500 hover:text-green-600 font-medium">
                        <svg class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.072.043.419-.101.824z"/></svg>
                        <span>Tanya Admin via WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Related Vehicles -->
    @if($relatedVehicles->count() > 0)
        <div class="mt-16 pt-10 border-t border-gray-200">
            <h2 class="text-xl font-bold text-gray-900 mb-6">Pilihan Lain di Kategori Serupa</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($relatedVehicles as $relVehicle)
                    <x-vehicle-card :vehicle="$relVehicle" />
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
