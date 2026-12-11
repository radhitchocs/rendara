<x-filament-widgets::widget>
    <x-filament::section heading="Denah gedung (status saat ini)">
        @vite('resources/css/denah.css')
        @if ($config)
            <x-denah.viewer :config="$config" mode="admin" x-load x-load-src="{{ $scriptUrl }}" />
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
