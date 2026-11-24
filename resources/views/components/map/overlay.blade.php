{{-- Overlay awal MapSection.tsx (showInitialOverlay) --}}
<div x-show="showInitialOverlay"
     class="absolute inset-0 z-[90] flex items-center justify-center backdrop-blur-sm transition-all duration-500"
     data-testid="map-overlay">
    <div class="text-center bg-white text-black space-y-6 p-8 md:p-10 w-90 max-w-[calc(100%-2rem)] rounded-4xl drop-shadow-md">
        <div class="flex justify-center">
            <x-lucide name="map-pin" class="w-9 h-9" stroke-width="1" absolute-stroke-width :size="24" />
        </div>
        <div class="space-y-2">
            <p class="text-sm font-semibold drop-shadow break-words">
                Cari atau klik tombol untuk<br> melihat rental di peta
            </p>
        </div>
        <div class="space-y-4">
            <div class="flex items-center bg-white/90 backdrop-blur-md w-full px-6 py-4 rounded-full drop-shadow-sm transition-all duration-300 gap-3 cursor-text"
                 @click="$refs.overlayInput.focus()">
                <x-lucide name="search" :size="20" class="mr-2 size-5 shrink-0" />
                <input x-ref="overlayInput"
                       type="text"
                       x-model="searchQuery"
                       @input="onOverlayInput()"
                       @keydown.enter="searchQuery.trim() && showMap()"
                       placeholder="Cari mobil matic..."
                       aria-label="Cari rental"
                       class="bg-transparent outline-none w-full text-xs placeholder:text-gray-600 cursor-text">
            </div>
            <button type="button"
                    @click="showMap()"
                    class="bg-black hover:bg-gray-700 w-full text-white text-xs px-6 py-4 rounded-full transition-all duration-300 hover:scale-102 active:scale-95 flex items-center gap-3 mx-auto"
                    data-testid="map-show">
                <x-lucide name="locate" class="w-5 h-5" />
                Tampilkan Rental Terdekat
            </button>
        </div>
    </div>
</div>
