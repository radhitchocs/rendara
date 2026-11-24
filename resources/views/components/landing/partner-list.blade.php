{{-- Padanan src/components/layout/ListUmkmSection.tsx (rating diganti harga mulai) --}}
@props(['partners'])
@php
    $typeMeta = [
        'car' => ['label' => 'Mobil', 'color' => 'bg-type-car', 'icon' => 'car'],
        'motorcycle' => ['label' => 'Motor', 'color' => 'bg-type-motorcycle', 'icon' => 'motorbike'],
        'both' => ['label' => 'Mobil & Motor', 'color' => 'bg-type-both', 'icon' => 'car'],
    ];
    $joinUrl = 'https://wa.me/'.config('rendara.admin_whatsapp').'?text='.rawurlencode('Halo Admin Rendara, saya ingin mendaftarkan usaha rental saya sebagai mitra.');
@endphp
<section class="relative min-h-screen bg-white py-16 md:py-32 px-4" id="mitra-pilihan">
    <div class="max-w-5xl mx-auto">
        <h2 class="text-lg font-medium text-gray-700 mb-6" data-reveal style="--reveal-y: 20px; --reveal-duration: .6s">
            Ada apa aja sih di sekitarku ?
        </h2>

        <div class="space-y-4">
            @forelse ($partners as $i => $partner)
                @php $meta = $typeMeta[$partner['pin_type']]; @endphp
                <a href="{{ route('partners.show', $partner['slug']) }}"
                   class="flex items-center justify-between gap-4 bg-white rounded-full px-6 py-4 shadow-sm border border-gray-100 hover:shadow-md transition-shadow"
                   data-reveal style="--reveal-y: 20px; --reveal-duration: .6s; --reveal-delay: {{ $i * 0.1 }}s">
                    <div class="flex items-center space-x-4 min-w-0">
                        <div class="w-12 h-12 rounded-full overflow-hidden flex-shrink-0 bg-gray-200 transition-transform duration-300 hover:scale-105">
                            <img src="{{ $partner['cover_url'] }}" alt="{{ $partner['name'] }}" width="48" height="48" loading="lazy" class="w-full h-full object-cover">
                        </div>

                        <div class="flex flex-col gap-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-gray-800 font-medium truncate">{{ $partner['name'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="inline-flex justify-center rounded-md border border-transparent py-0.5 font-medium w-fit whitespace-nowrap shrink-0 overflow-hidden h-5 px-2 text-xs text-black items-center gap-1.5 {{ $meta['color'] }}">
                                    <x-lucide :name="$meta['icon']" class="h-3 w-3 rotate-12" />
                                    <span>{{ $meta['label'] }}</span>
                                </span>
                                <span class="text-gray-500 text-sm truncate">{{ $partner['summary'] }}</span>
                            </div>
                        </div>
                    </div>

                    @if ($partner['min_daily_rate'])
                        <div class="flex items-center space-x-2 shrink-0">
                            <span class="text-gray-500 text-xs hidden sm:inline">mulai</span>
                            <span class="text-gray-900 font-semibold">Rp {{ number_format($partner['min_daily_rate'], 0, ',', '.') }}</span>
                            <span class="text-gray-500 text-xs hidden sm:inline">/hari</span>
                        </div>
                    @endif
                </a>
            @empty
                <p class="text-gray-500 text-sm">Belum ada mitra rental yang aktif.</p>
            @endforelse
        </div>

        <div class="mt-12 flex justify-center" data-reveal style="--reveal-y: 0; --reveal-scale: .8; --reveal-duration: .5s; --reveal-delay: .2s">
            <a href="{{ $joinUrl }}" target="_blank" rel="noopener noreferrer"
               class="group flex items-center gap-3 bg-black text-white rounded-full px-8 py-4 shadow-lg hover:shadow-xl transition-all duration-300 transform hover:scale-105 active:scale-95">
                <x-lucide name="plus" class="w-5 h-5 group-hover:rotate-90 transition-transform duration-300" />
                <span class="font-medium">Punya usaha rental? Gabung jadi mitra sekarang!</span>
            </a>
        </div>
    </div>
</section>
