@extends('layouts.app')

@section('title', $partner->name . ' - Profil & Armada Rental Rendara')
@section('meta_description', $partner->description ?? 'Sewa mobil dan motor terpercaya di ' . $partner->name . '. Cek ketersediaan unit, tarif harian, dan pesan online.')

{{-- Padanan wia-umkm src/app/[slug]/umkm-detail-client.tsx --}}
@php
    $days = ['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu'];
    $todayKey = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'][now('Asia/Jakarta')->dayOfWeek];
    $hours = $partner->normalizedOpeningHours();
    $isOpen = $partner->isOpenNow();
    $hasCars = $partner->vehicles->contains(fn ($v) => $v->isCar());
    $hasMotorcycles = $partner->vehicles->contains(fn ($v) => $v->isMotorcycle());
    $type = match (true) {
        $hasCars && ! $hasMotorcycles => ['label' => 'Mobil', 'color' => 'bg-type-car', 'icon' => 'car'],
        $hasMotorcycles && ! $hasCars => ['label' => 'Motor', 'color' => 'bg-type-motorcycle', 'icon' => 'motorbike'],
        default => ['label' => 'Mobil & Motor', 'color' => 'bg-type-both', 'icon' => 'car'],
    };
    $minRate = $partner->vehicles->min('daily_rate');
    $coverUrl = $partner->cover_path ? asset('storage/'.$partner->cover_path) : null;
    $directions = "https://www.google.com/maps/dir/?api=1&destination={$partner->latitude},{$partner->longitude}";
    $waNumber = preg_replace('/\D/', '', (string) $partner->whatsapp);
@endphp

@section('content')
<div class="rd-container" x-data="{ copied: false, async share() {
        const data = { title: @js($partner->name), text: @js($partner->description), url: window.location.href };
        if (navigator.share) { try { await navigator.share(data); } catch (e) {} return; }
        await navigator.clipboard.writeText(window.location.href);
        this.copied = true; setTimeout(() => this.copied = false, 2000);
    } }">

    <div class="mb-16 w-full">
        <div @class(['relative overflow-hidden rounded-2xl bg-gray-100', 'aspect-video' => $coverUrl, 'aspect-[5/2]' => ! $coverUrl])>
            <img src="{{ $coverUrl ?? asset('images/partner-placeholder.svg') }}" alt="{{ $partner->name }}"
                 class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
        </div>
    </div>

    <div class="grid gap-8 lg:grid-cols-3">
        <div class="space-y-8 lg:col-span-2">
            <div>
                <div class="mb-4 flex flex-wrap items-center gap-2">
                    <span class="inline-flex h-7 items-center gap-2 rounded-md px-3 text-sm font-medium text-black {{ $type['color'] }}">
                        <x-lucide :name="$type['icon']" class="h-4 w-4" />
                        {{ $type['label'] }}
                    </span>
                    @if ($minRate)
                        <span class="text-lg font-bold">Mulai Rp {{ number_format($minRate, 0, ',', '.') }}<span class="text-sm font-normal text-gray-500">/hari</span></span>
                    @endif
                    <button type="button" @click="share()" class="ml-auto flex items-center gap-2 rounded-full bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 transition-all hover:bg-gray-200">
                        <x-lucide name="share-2" class="h-4 w-4" />
                        Bagikan
                    </button>
                </div>

                <h1 class="mb-3 text-4xl font-bold text-gray-900 lg:text-5xl">{{ $partner->name }}</h1>

                @if ($partner->description)
                    <p class="mb-4 text-lg text-gray-600">{{ $partner->description }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex items-center gap-2">
                        <div @class(['h-2 w-2 rounded-full', 'bg-green-500' => $isOpen, 'bg-red-500' => ! $isOpen])></div>
                        <span class="text-sm font-medium text-gray-700">{{ $isOpen ? 'Buka Sekarang' : 'Tutup' }}</span>
                        @unless ($hours[$todayKey]['closed'])
                            <span class="text-sm text-gray-500">&bull; {{ $hours[$todayKey]['open'] }} - {{ $hours[$todayKey]['close'] }}</span>
                        @endunless
                    </div>
                    <div class="h-4 w-px bg-gray-200"></div>
                    <span class="text-sm text-gray-500">{{ $partner->vehicles->count() }} unit armada</span>
                </div>
            </div>

            <div id="armada" class="scroll-mt-24">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold text-gray-900">Armada</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach (['all' => 'Semua ('.$partner->vehicles->count().')', 'car' => 'Mobil', 'motorcycle' => 'Motor'] as $key => $label)
                            <a href="{{ route('partners.show', ['slug' => $partner->slug, 'type' => $key]) }}#armada"
                               @class([
                                   'flex items-center rounded-full border border-black px-3 py-0.5 text-xs transition-all duration-200 sm:px-5 sm:text-sm',
                                   'bg-black text-white hover:brightness-95' => $selectedType === $key,
                                   'bg-white/80 text-black hover:bg-white hover:shadow-sm' => $selectedType !== $key,
                               ])>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>

                @if ($vehicles->count() > 0)
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        @foreach ($vehicles as $vehicle)
                            <x-vehicle-card :vehicle="$vehicle" :show-partner="false" />
                        @endforeach
                    </div>
                @else
                    <div class="flex flex-col items-center justify-center rounded-3xl border border-gray-100 p-12 text-center">
                        <div class="mb-4 flex h-24 w-24 items-center justify-center rounded-full bg-gray-100">
                            <x-lucide name="car" class="h-10 w-10 text-gray-400" />
                        </div>
                        <p class="font-medium text-gray-600">Belum ada unit untuk kategori ini</p>
                        <a href="{{ route('partners.show', ['slug' => $partner->slug, 'type' => 'all']) }}#armada" class="rd-btn-secondary mt-4">Lihat Semua Unit</a>
                    </div>
                @endif
            </div>

            <div>
                <h2 class="mb-4 text-xl font-semibold text-gray-900">Jam Operasional</h2>
                <div class="space-y-2">
                    @foreach ($days as $key => $name)
                        <div @class([
                            'flex items-center justify-between rounded-lg px-4 py-3 transition-colors',
                            'bg-gray-900 text-white' => $key === $todayKey,
                            'bg-gray-50 text-gray-700' => $key !== $todayKey,
                        ])>
                            <span @class(['font-semibold' => $key === $todayKey, 'font-medium' => $key !== $todayKey])>{{ $name }}</span>
                            <span @class(['text-sm', 'font-medium' => $key === $todayKey])>
                                {{ $hours[$key]['closed'] ? 'Tutup' : $hours[$key]['open'].' - '.$hours[$key]['close'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <h2 class="mb-4 text-xl font-semibold text-gray-900">Lokasi</h2>
                <p class="mb-4 text-gray-600">{{ $partner->address }}</p>
                <a href="{{ $directions }}" target="_blank" rel="noopener noreferrer"
                   class="flex w-full items-center justify-center gap-2 rounded-xl bg-gray-900 px-6 py-3 font-medium text-white transition-all hover:bg-gray-800">
                    <x-lucide name="navigation" class="h-5 w-5" />
                    Petunjuk Arah
                </a>
            </div>
        </div>

        <div>
            <div class="sticky top-24 space-y-6">
                <div class="overflow-hidden rounded-xl bg-white shadow-lg">
                    <div class="space-y-3 p-6">
                        <h2 class="mb-4 text-xl font-semibold text-gray-900">Hubungi Mitra</h2>

                        @if ($partner->whatsapp)
                            <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer"
                               class="flex items-center gap-3 rounded-xl bg-green-500 px-5 py-4 font-medium text-black transition-all hover:bg-green-600">
                                <x-lucide name="phone" class="h-5 w-5" />
                                <div class="flex-1 text-left">
                                    <div class="text-xs">WhatsApp</div>
                                    <div>{{ str_starts_with($waNumber, '62') ? '0'.substr($waNumber, 2) : $partner->whatsapp }}</div>
                                </div>
                            </a>
                        @endif

                        @if ($partner->phone)
                            <a href="tel:{{ $partner->phone }}" class="flex items-center gap-3 rounded-xl border bg-white px-5 py-4 font-medium text-gray-900 transition-all hover:bg-gray-50">
                                <x-lucide name="phone-call" class="h-5 w-5" />
                                <div class="flex-1 text-left">
                                    <div class="text-xs text-gray-500">Telepon</div>
                                    <div>{{ $partner->phone }}</div>
                                </div>
                            </a>
                        @endif

                        @if ($partner->instagram)
                            <a href="https://instagram.com/{{ ltrim($partner->instagram, '@') }}" target="_blank" rel="noopener noreferrer"
                               class="flex items-center gap-3 rounded-xl border bg-white px-5 py-4 font-medium text-gray-900 transition-all hover:bg-gray-50">
                                <x-lucide name="instagram" class="h-5 w-5 text-pink-600" />
                                <div class="flex-1 text-left">
                                    <div class="text-xs text-gray-500">Instagram</div>
                                    <div>{{ $partner->instagram }}</div>
                                </div>
                            </a>
                        @endif
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl bg-white shadow-lg">
                    <div class="space-y-2 p-6">
                        <h2 class="mb-2 text-xl font-semibold text-gray-900">Rekening Pembayaran</h2>
                        <p class="text-sm text-gray-500">Transfer sewa langsung ke rekening resmi mitra:</p>
                        <div class="rounded-xl bg-gray-50 px-5 py-4">
                            <p class="text-xs text-gray-500">{{ $partner->bank_name }}</p>
                            <p class="font-mono text-lg font-bold tracking-wider text-gray-900">{{ $partner->bank_account_no }}</p>
                            <p class="text-sm text-gray-600">a.n. {{ $partner->bank_account_holder }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div x-show="copied" x-cloak x-transition.opacity.duration.300ms
         class="fixed bottom-8 left-1/2 z-[200] -translate-x-1/2 rounded-full bg-gray-900 px-6 py-3 text-white shadow-lg">
        Link berhasil disalin!
    </div>
</div>
@endsection
