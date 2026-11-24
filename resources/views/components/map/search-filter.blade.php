{{-- Padanan src/components/map/MapSearchFilter.tsx --}}
@props(['chips' => []])
<div class="flex flex-col sm:flex-row items-stretch sm:items-center w-full gap-2 sm:gap-3 transition-all duration-300">
    <div class="flex items-center bg-white/90 backdrop-blur-md rounded-full shadow-sm px-3 py-2 flex-grow transition-all duration-300 cursor-text min-w-0"
         @click="$refs.searchInput.focus()">
        <x-lucide name="search" :size="18" class="mr-2 flex-shrink-0 size-[18px] sm:w-5 sm:h-5" />
        <input x-ref="searchInput"
               type="text"
               x-model="searchQuery"
               placeholder="Cari rental, cari mobil matic..."
               aria-label="Cari rental atau kendaraan"
               class="bg-transparent outline-none w-full text-xs sm:text-sm placeholder:text-gray-600 cursor-text min-w-0"
               data-testid="map-search">
        <button type="button"
                x-show="searchQuery"
                x-cloak
                @click.stop="searchQuery = ''"
                class="ml-2 hover:bg-gray-200 rounded-full p-1 transition-colors flex-shrink-0"
                aria-label="Hapus pencarian">
            <x-lucide name="x" :size="16" class="size-4" />
        </button>
    </div>

    <div class="flex items-center flex-nowrap sm:flex-wrap gap-1.5 sm:gap-2 transition-all duration-300 select-none overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden pb-1 sm:pb-0 -mx-1 px-1 sm:mx-0 sm:px-0"
         role="group" aria-label="Filter tipe dan kategori kendaraan">
        @foreach ($chips as $i => $chip)
            @php
                $activeColor = match (true) {
                    $chip['id'] === 'all' => 'bg-black',
                    $chip['id'] === 'type:car' => 'bg-type-car',
                    $chip['id'] === 'type:motorcycle' => 'bg-type-motorcycle',
                    default => ['bg-cat-3', 'bg-cat-4', 'bg-cat-5', 'bg-cat-1', 'bg-cat-2'][($i - 3) % 5],
                };
            @endphp
            <button type="button"
                    @click="toggleFilter(@js($chip['id']))"
                    :aria-pressed="isChipActive(@js($chip['id']))"
                    data-chip="{{ $chip['id'] }}"
                    class="flex items-center px-3 sm:px-5 py-0.5 border-black rounded-full border text-xs sm:text-sm transition-all duration-200 ease-in-out transform whitespace-nowrap overflow-hidden cursor-pointer active:scale-97 active:translate-y-0.5 flex-shrink-0"
                    :class="isChipActive(@js($chip['id']))
                        ? '{{ $activeColor }} text-white hover:shadow-md hover:brightness-95'
                        : 'text-black bg-white/80 backdrop-blur-md hover:bg-white hover:shadow-sm'">
                <span class="transition-all duration-300">{{ $chip['label'] }}</span>
                @if ($chip['id'] !== 'all')
                    <span class="transition-all duration-300"
                          :class="isChipActive(@js($chip['id'])) ? 'opacity-100 w-3 ml-0 pl-1' : 'opacity-0 w-0 ml-0'">
                        <x-lucide name="x" :size="12" stroke-width="1.5" class="size-3 sm:w-3.5 sm:h-3.5" />
                    </span>
                @endif
            </button>
        @endforeach

        <button type="button"
                x-show="activeFilters.length > 0"
                x-cloak
                @click="clearFilters()"
                class="group/clear relative flex items-center justify-center w-7 h-7 sm:w-8 sm:h-8 rounded-full active:scale-95 active:translate-y-0.5 border border-black bg-white hover:bg-black hover:border-white hover:text-white transition-all duration-200 cursor-pointer flex-shrink-0"
                aria-label="Hapus Filter">
            <x-lucide name="x" :size="14" class="size-3.5 sm:w-4 sm:h-4" />
            <x-map.tooltip side="bottom">Hapus Filter</x-map.tooltip>
        </button>
    </div>
</div>
