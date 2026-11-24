/**
 * Membangkitkan resources/views/components/lucide.blade.php dari lucide (ISC).
 * Sumber: node_modules/lucide-react di wia-umkm (versi sama: 0.553.0), dibaca saja.
 * Jalankan: node scripts/fidelity/build-icons.mjs /path/ke/lucide-react/dist/esm/icons
 */
import { writeFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const dir = process.argv[2];
const names = [
    'search', 'x', 'map-pin', 'locate', 'plus', 'minus', 'fullscreen', 'minimize', 'arrow-up-right',
    'clock', 'chevrons-up-down', 'chevron-down', 'phone', 'phone-call', 'instagram', 'undo', 'store',
    'car', 'motorbike', 'arrow-left', 'arrow-right', 'share-2', 'navigation', 'message-circle', 'calendar',
    'check', 'circle-check', 'shield', 'upload', 'info', 'users', 'fuel', 'settings', 'copy', 'search-x',
    'loader-circle', 'key-round', 'banknote', 'receipt', 'circle-alert', 'clock-alert', 'user', 'id-card',
];
const esc = (v) => String(v).replace(/"/g, '&quot;');
const out = {};
for (const n of names) {
    const mod = await import(pathToFileURL(`${dir}/${n}.js`).href);
    out[n] = mod.__iconNode
        .map(([tag, attrs]) => `<${tag} ${Object.entries(attrs).filter(([k]) => k !== 'key').map(([k, v]) => `${k}="${esc(v)}"`).join(' ')}/>`)
        .join('');
}
const php = Object.entries(out).map(([k, v]) => `        '${k}' => '${v.replace(/'/g, "\\'")}',`).join('\n');
writeFileSync('resources/views/components/lucide.blade.php', `{{--
    Ikon lucide (ISC License, lucide v0.553.0 — sama dengan wia-umkm).
    Dibangkitkan oleh scripts/fidelity/build-icons.mjs; jangan diedit manual.
    Pemakaian: <x-lucide name="search" class="size-4" stroke-width="2" />
--}}
@props(['name', 'strokeWidth' => 2, 'absoluteStrokeWidth' => false, 'size' => 24])
@php
    $icons = [
${php}
    ];
    // absoluteStrokeWidth (lucide): stroke tetap secara piksel terhadap ukuran render
    $sw = $absoluteStrokeWidth ? ($strokeWidth * 24 / $size) : $strokeWidth;
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $sw }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'lucide lucide-'.$name]) }}>{!! $icons[$name] !!}</svg>
`);
console.log('icons', Object.keys(out).length);
