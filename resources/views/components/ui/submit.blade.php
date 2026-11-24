{{--
    Tombol submit dengan status memuat (cegah klik ganda). Form induk wajib punya
    state Alpine `submitting` yang di-set true saat @submit.
    Contoh: <x-ui.submit loading-text="Mengirim…" icon="arrow-right">Kirim</x-ui.submit>
--}}
@props(['loadingText' => 'Memproses…', 'icon' => null])
<button type="submit"
        :aria-busy="submitting"
        {{ $attributes->merge(['class' => 'rd-btn-primary w-full py-3.5 disabled:cursor-not-allowed']) }}>
    <span x-show="!submitting" class="inline-flex items-center gap-2">
        {{ $slot }}
        @if ($icon)
            <x-lucide :name="$icon" class="size-4" />
        @endif
    </span>
    <span x-show="submitting" x-cloak class="inline-flex items-center gap-2">
        <x-lucide name="loader-circle" class="size-4 animate-spin" />
        {{ $loadingText }}
    </span>
</button>
