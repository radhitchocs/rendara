{{--
    Splash pembuka (kunjungan pertama per sesi, hanya halaman pintu masuk).
    Tampil/tidaknya diputuskan skrip mini di <head> (layouts/app) sebelum render pertama;
    intro murni CSS (resources/css/app.css: .rd-splash*), keluar diatur resources/js/splash.js.
--}}
<div id="rd-splash" class="rd-splash" role="status" aria-label="Memuat Rendara">
    <div class="rd-splash__bg"></div>

    <div class="rd-splash__stage">
        <div class="rd-splash__brand">
            <span class="rd-splash__word" data-splash="word" aria-hidden="true">
                @foreach (str_split('RENDARA') as $i => $letter)
                    <span class="rd-splash__letter" style="--i: {{ $i }}">{{ $letter }}</span>
                @endforeach
            </span>

            {{-- Sama persis dengan public/images/rendara-mark.svg agar serah-terima ke hero mulus --}}
            <svg class="rd-splash__mark" data-splash="mark" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <defs>
                    <clipPath id="rd-splash-clip"><rect x="2" y="2" width="28" height="28" rx="6"/></clipPath>
                </defs>
                <rect class="rd-splash__square" x="2" y="2" width="28" height="28" rx="6" fill="#000"/>
                <g clip-path="url(#rd-splash-clip)">
                    <g class="rd-splash__car">
                        <path d="M8 19 L13 10 L19 10 L24 19 Z" fill="#fff"/>
                        <circle cx="11" cy="20" r="2.5" fill="#fff" stroke="#000" stroke-width="1"/>
                        <circle cx="21" cy="20" r="2.5" fill="#fff" stroke="#000" stroke-width="1"/>
                    </g>
                </g>
            </svg>
        </div>

        <svg class="rd-splash__route" viewBox="0 0 240 48" fill="none" aria-hidden="true">
            <defs>
                <mask id="rd-splash-route-mask" maskUnits="userSpaceOnUse" x="0" y="0" width="240" height="48">
                    <path class="rd-splash__path-mask" d="M6 38 C 50 38, 60 14, 104 18 S 170 40, 206 22" stroke="#fff" stroke-width="8" stroke-linecap="round" pathLength="100" stroke-dasharray="100" fill="none"/>
                </mask>
            </defs>
            <path d="M6 38 C 50 38, 60 14, 104 18 S 170 40, 206 22" stroke="#d1d5db" stroke-width="3" stroke-linecap="round" stroke-dasharray="0.1 9" mask="url(#rd-splash-route-mask)"/>
            <g class="rd-splash__pin">
                <path d="M221.8 33.9c-6.1-8.5-7.2-9.4-7.2-12.5 0-4.3 3.6-7.8 8-7.8s8 3.5 8 7.8c0 3.1-1.1 4-7.2 12.5-.2.3-.5.4-.8.4s-.6-.1-.8-.4z" fill="#FF6B35"/>
                <circle cx="222.6" cy="21.2" r="2.6" fill="#fff"/>
            </g>
        </svg>

        <p class="rd-splash__tagline" aria-hidden="true">cari. jelajahi. temukan.</p>
    </div>
</div>
