{{-- Padanan src/components/map/sidebar/UmkmListHeader.tsx --}}
<div class="border-b px-4 py-2 flex justify-start items-baseline" style="animation: rd-fade-down 0.3s both">
    <span class="text-xl font-bold whitespace-nowrap">Daftar Rental</span>
    <div class="text-sm flex items-center ml-2 min-w-0 pr-8 sm:pr-0" style="animation: rd-pop-in 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) 0.2s both">
        <span class="truncate" x-text="loading ? 'Memuat…' : filtered.length + ' rental ditemukan'" data-testid="map-count"></span>
    </div>
</div>
