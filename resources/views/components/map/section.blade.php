{{--
    Padanan wia-umkm src/components/layout/MapSection.tsx.
    Props:
      - chips: daftar chip filter [{id, label}] (lihat MapController::chipCategories)
      - eager: muat OpenLayers segera (halaman /peta) atau saat mendekati viewport (landing)
--}}
@props(['chips' => [], 'eager' => false])
@php
    $config = [
        'dataUrl' => route('map.data'),
        'tileKey' => config('rendara.map.thunderforest_key'),
        'center' => config('rendara.map.center'),
        'zoom' => config('rendara.map.zoom'),
        'minZoom' => config('rendara.map.min_zoom'),
        'maxZoom' => config('rendara.map.max_zoom'),
        'eager' => $eager,
        'chips' => array_merge(
            [
                ['id' => 'all', 'label' => 'Semua'],
                ['id' => 'type:car', 'label' => 'Mobil'],
                ['id' => 'type:motorcycle', 'label' => 'Motor'],
            ],
            array_map(fn ($c) => ['id' => 'cat:'.$c['slug'], 'label' => $c['label']], $chips),
        ),
    ];
@endphp
@php
    // Tinggi kotak inline: /peta (eager) mengisi layar di bawah nav; landing mobile berupa pratinjau.
    $inlineBox = 'relative shadow-md rounded-3xl md:rounded-4xl md:h-[90vh] md:max-h-[800px] '
        .($eager ? 'h-[calc(100svh-6.5rem)]' : 'h-[78svh]');
@endphp
<section class="w-full bg-white rounded-t-[40px] md:rounded-t-[64px] relative" x-data="mapSection(@js($config))">
    <div id="map-section" class="mx-auto px-3 py-4 md:px-6 md:py-8 scroll-mt-4">
        <div x-ref="slot" class="[--box-radius:1.5rem] md:[--box-radius:2rem]" :style="slotStyle()">
        <div x-ref="box"
             class="overflow-hidden isolate bg-map-canvas w-full {{ $inlineBox }}"
             :class="{
                 'fixed z-[100] shadow-2xl': isFullscreen || isTransitioning,
                 @js($inlineBox): !(isFullscreen || isTransitioning),
             }"
             :style="boxStyle()"
             data-testid="map-box">

            <x-map.overlay />

            <div class="h-full" style="transition: opacity 0.4s ease-in-out; filter: blur(8px); pointer-events: none;"
                 :style="{
                     opacity: isTransitioning ? 0.95 : 1,
                     filter: showInitialOverlay ? 'blur(8px)' : 'none',
                     pointerEvents: showInitialOverlay || mobileLocked ? 'none' : 'auto',
                 }">
                <div x-ref="map" id="map" class="relative w-full h-full lg:h-screen cursor-pointer" role="region" aria-label="Peta Mitra Rental"></div>

                <x-map.popover />

                <x-map.controls />
            </div>

            <div class="absolute top-2 left-2 sm:top-4 sm:left-7 z-[50] flex items-center gap-2 transition-opacity duration-300 w-[calc(100%-1rem)] sm:w-auto"
                 style="opacity: 0"
                 :style="{ opacity: isTransitioning || showInitialOverlay || mobileLocked ? 0 : 1, zIndex: dateOpen ? 85 : 50 }"
                 @click.outside="dateOpen = false"
                 :inert="showInitialOverlay || mobileLocked">
                <x-map.search-filter :chips="$config['chips']" />
            </div>

            {{-- Tombol layar penuh (≥ 768 px). Di mobile pindah ke tumpukan kontrol agar tidak tertutup bottom sheet. --}}
            <button type="button"
                    @click="toggleFullscreen()"
                    class="absolute bottom-4 z-[50] hidden md:flex bg-black/70 text-white px-4 py-2 rounded-full text-sm items-center gap-2 hover:bg-black transition-all duration-300 left-10"
                    :style="{ opacity: isTransitioning ? 0 : 1 }"
                    :aria-pressed="isFullscreen"
                    data-testid="map-fullscreen">
                <template x-if="!isFullscreen">
                    <span class="flex items-center gap-2"><x-lucide name="fullscreen" class="w-4 h-4" /><span>Layar Penuh</span></span>
                </template>
                <template x-if="isFullscreen">
                    <span class="flex items-center gap-2"><x-lucide name="minimize" class="w-4 h-4" /><span>Keluar Fullscreen</span></span>
                </template>
            </button>

            {{-- Mobile di landing: peta inline dikunci agar scroll halaman tetap mulus; ketuk untuk menjelajah --}}
            <button type="button"
                    x-show="mobileLocked"
                    x-cloak
                    @click="enterFullscreen()"
                    class="absolute inset-0 z-[88] flex items-end justify-center pb-6 bg-gradient-to-t from-black/25 via-transparent to-transparent"
                    aria-label="Buka peta layar penuh"
                    data-testid="map-mobile-open">
                <span class="flex items-center gap-2 rounded-full bg-black/80 px-5 py-3 text-sm text-white shadow-lg">
                    <x-lucide name="fullscreen" class="size-4" />
                    Ketuk untuk menjelajah peta
                </span>
            </button>

            <x-map.sidebar />
        </div>
        </div>
    </div>
</section>
