{{-- Padanan src/components/map/MapControls.tsx --}}
<div class="absolute bottom-4 right-4 sm:bottom-9 sm:right-9 lg:bottom-9 z-[80] flex flex-col gap-2" :style="controlsStyle()">
    {{-- Mobile: tombol layar penuh ada di sini (tombol kapsul kiri bawah tertutup bottom sheet) --}}
    <button type="button"
            @click="toggleFullscreen()"
            class="md:hidden w-10 h-10 bg-white shadow-md rounded-md flex items-center justify-center active:bg-gray-100 transition-colors"
            :aria-label="isFullscreen ? 'Keluar layar penuh' : 'Layar penuh'"
            data-testid="map-fullscreen-mobile">
        <span x-show="!isFullscreen"><x-lucide name="fullscreen" :size="18" stroke-width="1.5" class="size-[18px]" /></span>
        <span x-show="isFullscreen" x-cloak><x-lucide name="minimize" :size="18" stroke-width="1.5" class="size-[18px]" /></span>
    </button>

    <button type="button"
            @click="onLocateControl()"
            class="group/tip relative w-10 h-10 sm:w-[26px] sm:h-[26px] bg-white shadow-md cursor-pointer hover:bg-gray-100 active:bg-gray-100 transition-all flex items-center justify-center rounded-md sm:rounded-none"
            aria-label="Tampilkan rental"
            data-testid="map-locate">
        <x-lucide name="locate" :size="18" stroke-width="1" absolute-stroke-width class="size-[18px] sm:w-5 sm:h-5" ::class="locating && 'animate-pulse'" />
        <x-map.tooltip>Tampilkan Rental</x-map.tooltip>
    </button>

    <button type="button"
            @click="_engine?.zoomIn()"
            :disabled="currentZoom >= maxZoom"
            class="group/tip relative w-10 h-10 sm:w-[26px] sm:h-[26px] bg-white shadow-md border-b-1 hidden md:flex items-center justify-center cursor-pointer transition-colors rounded-md sm:rounded-none"
            :class="currentZoom >= maxZoom ? 'opacity-50' : 'hover:bg-gray-100 active:bg-gray-100'"
            aria-label="Perbesar"
            data-testid="map-zoom-in">
        <x-lucide name="plus" :size="18" stroke-width="1" absolute-stroke-width class="size-[18px] sm:w-5 sm:h-5" />
        <x-map.tooltip>Perbesar</x-map.tooltip>
    </button>

    <button type="button"
            @click="_engine?.zoomOut()"
            :disabled="currentZoom <= minZoom"
            class="group/tip relative w-10 h-10 sm:w-[26px] sm:h-[26px] bg-white shadow-lg hidden md:flex items-center justify-center cursor-pointer transition-colors rounded-md sm:rounded-none"
            :class="currentZoom <= minZoom ? 'opacity-50' : 'hover:bg-gray-100 active:bg-gray-100'"
            aria-label="Perkecil"
            data-testid="map-zoom-out">
        <x-lucide name="minus" :size="18" stroke-width="1" absolute-stroke-width class="size-[18px] sm:w-5 sm:h-5" />
        <x-map.tooltip>Perkecil</x-map.tooltip>
    </button>
</div>
