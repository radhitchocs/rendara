/**
 * Membangkitkan pin peta resources/images/pins/*.svg.
 * Bentuk tetes, ukuran 92x116, filter bayangan, dan cara penempatan glyph
 * (kotak 47px diputar 12° berpusat di 46,44; stroke hitam 4px) disalin dari
 * wia-umkm/public/icon/*.svg. Glyph diganti ikon lucide car / motorbike (ISC).
 */
import { writeFileSync } from 'node:fs';

const drop = 'M41.6833 105.84C9.89866 61.389 4 56.8305 4 40.5C4 18.1305 22.802 0 46 0C69.198 0 88 18.1305 88 40.5C88 56.8305 82.1013 61.38 50.3167 105.822C49.3553 107.145 47.7827 108 46 108C44.2173 108 42.6447 107.145 41.6973 105.84L41.688 105.822L41.6833 105.84Z';
const car = '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>';
const motorbike = '<path d="m18 14-1-3"/><path d="m3 9 6 2a2 2 0 0 1 2-2h2a2 2 0 0 1 1.99 1.81"/><path d="M8 17h3a1 1 0 0 0 1-1 6 6 0 0 1 6-6 1 1 0 0 0 1-1v-.75A5 5 0 0 0 17 5"/><circle cx="19" cy="17" r="3"/><circle cx="5" cy="17" r="3"/>';

// glyph(isi, pusatX, pusatY, skala) → stroke absolut 4px seperti acuan
const glyph = (inner, cx, cy, s) =>
    `<g transform="translate(${cx} ${cy}) rotate(12) scale(${s}) translate(-12 -12)" stroke="black" stroke-width="${(4 / s).toFixed(3)}" stroke-linecap="round" stroke-linejoin="round" fill="none">${inner}</g>`;

const pins = {
    car: { color: '#FF6B35', body: glyph(car, 46, 40, 2.15) },
    motorcycle: { color: '#0EA5E9', body: glyph(motorbike, 46, 40, 2.05) },
    both: { color: '#6366F1', body: glyph(car, 37, 31, 1.4) + glyph(motorbike, 56, 50, 1.35) },
};

for (const [name, { color, body }] of Object.entries(pins)) {
    writeFileSync(`resources/images/pins/pin-${name}.svg`, `<svg width="92" height="116" viewBox="0 0 92 116" fill="none" xmlns="http://www.w3.org/2000/svg">
<g filter="url(#rd_pin_shadow)">
<path d="${drop}" fill="${color}"/>
${body}
</g>
<defs>
<filter id="rd_pin_shadow" x="0" y="0" width="92" height="116" filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
<feFlood flood-opacity="0" result="BackgroundImageFix"/>
<feColorMatrix in="SourceAlpha" type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha"/>
<feOffset dy="4"/>
<feGaussianBlur stdDeviation="2"/>
<feComposite in2="hardAlpha" operator="out"/>
<feColorMatrix type="matrix" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0"/>
<feBlend mode="normal" in2="BackgroundImageFix" result="effect1_dropShadow"/>
<feBlend mode="normal" in="SourceGraphic" in2="effect1_dropShadow" result="shape"/>
</filter>
</defs>
</svg>
`);
}
console.log('pins written');
