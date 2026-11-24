{{-- Padanan src/components/map/sidebar/EmptyState.tsx --}}
<div class="flex flex-col items-center justify-center p-12 text-center" style="animation: rd-fade-scale 0.3s both" data-testid="map-empty">
    <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
        <x-lucide name="car" class="h-10 w-10 text-gray-400" />
    </div>
    <p class="text-gray-600 font-medium">Tidak ada rental yang sesuai</p>
    <p class="text-sm text-gray-500 mt-2">
        Coba ubah kata kunci atau filter kategori
    </p>
</div>
