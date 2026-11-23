@extends('layouts.app')

@section('title', $partner->name . ' - Profil & Armada Rental Rendara')
@section('meta_description', $partner->description ?? 'Sewa mobil dan motor terpercaya di ' . $partner->name . '. Cek ketersediaan unit, tarif harian, dan pesan online.')

@section('content')
<!-- Hero / Cover Banner -->
<div class="relative bg-slate-900 text-white">
    <div class="h-64 sm:h-80 w-full overflow-hidden relative">
        @if($partner->cover_path)
            <img src="{{ asset('storage/' . $partner->cover_path) }}" 
                 alt="{{ $partner->name }}" 
                 class="w-full h-full object-cover opacity-60">
        @else
            <div class="w-full h-full bg-gradient-to-r from-slate-900 via-amber-950 to-slate-900 opacity-80"></div>
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent"></div>
    </div>

    <!-- Partner Info Card Floating -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative -mt-24 sm:-mt-28 pb-8 z-10">
        <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-2xl border border-slate-200/80 text-slate-900">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex items-center gap-5">
                    @if($partner->logo_path)
                        <img src="{{ asset('storage/' . $partner->logo_path) }}" 
                             alt="{{ $partner->name }}" 
                             class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl object-cover border-2 border-amber-400 shadow-md bg-white">
                    @else
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-amber-500 text-slate-950 font-black text-3xl flex items-center justify-center border-2 border-amber-400 shadow-md">
                            {{ substr($partner->name, 0, 1) }}
                        </div>
                    @endif

                    <div>
                        <div class="flex items-center gap-2 mb-1 flex-wrap">
                            <h1 class="text-2xl sm:text-3xl font-black text-slate-900">{{ $partner->name }}</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold {{ $partner->isOpenNow() ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ $partner->isOpenNow() ? '● Buka Sekarang' : '○ Tutup' }}
                            </span>
                        </div>
                        <p class="text-sm text-slate-500 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>{{ $partner->address }}</span>
                        </p>
                    </div>
                </div>

                <!-- Contact & Action Buttons -->
                <div class="flex items-center gap-2.5 flex-wrap">
                    <a href="https://wa.me/{{ $partner->whatsapp }}" 
                       target="_blank" 
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs bg-emerald-500 hover:bg-emerald-600 text-white shadow-md shadow-emerald-500/20 transition-all">
                        <span>Chat WhatsApp</span>
                    </a>

                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $partner->latitude }},{{ $partner->longitude }}" 
                       target="_blank" 
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-semibold text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                        <span>Petunjuk Arah</span>
                    </a>
                </div>
            </div>

            @if($partner->description)
                <p class="mt-4 text-sm text-slate-600 leading-relaxed border-t border-slate-100 pt-4">
                    {{ $partner->description }}
                </p>
            @endif

            <!-- Info Bar: Bank & Hours -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6 pt-6 border-t border-slate-100">
                <!-- Direct Bank Account Info -->
                <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-4 flex items-start gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-500 text-slate-950 flex items-center justify-center shrink-0 font-bold">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-amber-900 block">Rekening Resmi Pembayaran Mitra</span>
                        <p class="text-sm font-black text-slate-900 mt-0.5">
                            Bank {{ $partner->bank_name }} - {{ $partner->bank_account_no }}
                        </p>
                        <p class="text-xs text-slate-600">a.n {{ $partner->bank_account_holder }}</p>
                    </div>
                </div>

                <!-- Operating Hours Summary -->
                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 flex items-start gap-3" x-data="{ expanded: false }">
                    <div class="w-10 h-10 rounded-xl bg-slate-200 text-slate-700 flex items-center justify-center shrink-0 font-bold">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700 block">Jam Operasional Hari Ini</span>
                            <button @click="expanded = !expanded" type="button" class="text-xs font-semibold text-amber-600 hover:underline">
                                <span x-text="expanded ? 'Tutup Rincian' : 'Lihat Semua Hari'"></span>
                            </button>
                        </div>
                        <p class="text-sm font-bold text-slate-900 mt-0.5">{{ $partner->getTodayHoursString() }}</p>

                        <!-- All days dropdown -->
                        <div x-show="expanded" class="mt-3 pt-3 border-t border-slate-200 space-y-1 text-xs" x-cloak>
                            @php
                                $days = [
                                    'senin' => 'Senin',
                                    'selasa' => 'Selasa',
                                    'rabu' => 'Rabu',
                                    'kamis' => 'Kamis',
                                    'jumat' => 'Jumat',
                                    'sabtu' => 'Sabtu',
                                    'minggu' => 'Minggu',
                                ];
                            @endphp
                            @foreach($days as $key => $name)
                                @php
                                    $h = $partner->opening_hours[$key] ?? null;
                                    $str = 'Tutup';
                                    if (is_array($h) && isset($h['open'], $h['close'])) {
                                        $str = $h['open'] . ' - ' . $h['close'] . ' WIB';
                                    } elseif (is_string($h)) {
                                        $str = $h;
                                    }
                                @endphp
                                <div class="flex justify-between py-0.5 text-slate-600">
                                    <span class="font-medium">{{ $name }}</span>
                                    <span>{{ $str }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Fleet Section -->
<section class="py-12 bg-slate-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8">
            <div>
                <h2 class="text-2xl font-black text-slate-900">Armada Tersedia di {{ $partner->name }}</h2>
                <p class="text-xs text-slate-500 mt-1">Pilih kendaraan sesuai kebutuhan perjalanan Anda.</p>
            </div>

            <!-- Filter Type Tabs -->
            <div class="inline-flex p-1 rounded-xl bg-slate-200/80">
                <a href="{{ route('partners.show', ['slug' => $partner->slug, 'type' => 'all']) }}" 
                   class="px-4 py-2 rounded-lg text-xs font-bold transition-all {{ $selectedType === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua ({{ $partner->vehicles->count() }})
                </a>
                <a href="{{ route('partners.show', ['slug' => $partner->slug, 'type' => 'car']) }}" 
                   class="px-4 py-2 rounded-lg text-xs font-bold transition-all {{ $selectedType === 'car' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    🚗 Mobil
                </a>
                <a href="{{ route('partners.show', ['slug' => $partner->slug, 'type' => 'motorcycle']) }}" 
                   class="px-4 py-2 rounded-lg text-xs font-bold transition-all {{ $selectedType === 'motorcycle' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    🛵 Motor
                </a>
            </div>
        </div>

        @if($vehicles->count() > 0)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($vehicles as $vehicle)
                    <x-vehicle-card :vehicle="$vehicle" />
                @endforeach
            </div>
        @else
            <div class="text-center py-16 bg-white rounded-3xl border border-slate-200 p-8">
                <p class="text-base font-bold text-slate-700">Belum ada unit armada untuk kategori ini.</p>
                <p class="text-xs text-slate-400 mt-1">Silakan pilih kategori lain atau hubungi mitra melalui WhatsApp.</p>
                <a href="{{ route('partners.show', ['slug' => $partner->slug, 'type' => 'all']) }}" class="mt-4 inline-block px-4 py-2 bg-slate-100 rounded-xl text-xs font-bold text-slate-700">Lihat Semua Unit</a>
            </div>
        @endif
    </div>
</section>
@endsection
