<x-filament-panels::page>
    @vite('resources/css/denah.css')
    @if ($config)
        <x-denah.viewer :config="$config" mode="admin" x-load x-load-src="{{ $scriptUrl }}" />
    @else
        <p>Belum ada data gedung.</p>
    @endif
</x-filament-panels::page>
