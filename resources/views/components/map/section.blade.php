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
<section class="w-full bg-white rounded-t-[64px] relative z-0" x-data="mapSection(@js($config))">
    <div id="map-section" class="mx-auto px-6 py-8">
        <div x-ref="box"
             class="overflow-hidden isolate bg-map-canvas w-full relative rounded-4xl shadow-md h-[90vh] max-h-[800px]"
             :class="{
                 'fixed z-[100]': isFullscreen || isTransitioning,
                 'relative rounded-4xl shadow-md h-[90vh] max-h-[800px]': !(isFullscreen || isTransitioning),
             }"
             :style="boxStyle()"
             data-testid="map-box">

            <x-map.overlay />

            <div style="transition: opacity 0.4s ease-in-out; filter: blur(8px); pointer-events: none;"
                 :style="{
                     opacity: isTransitioning ? 0.95 : 1,
                     filter: showInitialOverlay ? 'blur(8px)' : 'none',
                     pointerEvents: showInitialOverlay ? 'none' : 'auto',
                 }">
                <div x-ref="map" id="map" class="relative w-full h-screen cursor-pointer" role="region" aria-label="Peta Mitra Rental"></div>

                <x-map.popover />

                <x-map.controls />
            </div>

            <div class="absolute top-2 left-2 sm:top-4 sm:left-7 z-[50] flex items-center gap-2 transition-opacity duration-300 w-[calc(100%-1rem)] sm:w-auto"
                 style="opacity: 0"
                 :style="{ opacity: isTransitioning || showInitialOverlay ? 0 : 1, zIndex: dateOpen ? 85 : 50 }"
                 @click.outside="dateOpen = false"
                 :inert="showInitialOverlay">
                <x-map.search-filter :chips="$config['chips']" />
            </div>

            <button type="button"
                    @click="toggleFullscreen()"
                    class="absolute bottom-4 z-[50] bg-black/70 text-white px-3 py-1.5 sm:px-4 sm:py-2 rounded-full text-xs sm:text-sm flex items-center gap-2 hover:bg-black transition-all duration-300 left-4 right-4 justify-center md:right-auto md:justify-start md:left-10"
                    :style="{ opacity: isTransitioning ? 0 : 1 }"
                    data-testid="map-fullscreen">
                <template x-if="!isFullscreen">
                    <span class="flex items-center gap-2"><x-lucide name="fullscreen" class="w-4 h-4" /><span>Layar Penuh</span></span>
                </template>
                <template x-if="isFullscreen">
                    <span class="flex items-center gap-2"><x-lucide name="minimize" class="w-4 h-4" /><span>Keluar Fullscreen</span></span>
                </template>
            </button>

            <x-map.sidebar />
        </div>
    </div>
</section>
