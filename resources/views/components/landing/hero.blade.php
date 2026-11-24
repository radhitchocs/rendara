{{--
    Padanan src/components/layout/HeroSection.tsx.
    Disesuaikan agar presisi di layar pendek: konten dipusatkan vertikal dalam satu layar,
    ukuran ilustrasi dibatasi tinggi viewport (tidak terpotong), wordmark rata atas ilustrasi
    dan tagline rata bawah.
--}}
<section class="relative bg-white overflow-hidden min-h-svh flex items-center pt-10 pb-14 md:py-12">
    <div class="relative max-w-7xl mx-auto w-full px-4 md:px-6">
        <div class="mb-12 flex items-center justify-center gap-3 md:hidden">
            <h2 data-splash-target="word" class="text-[clamp(2.5rem,12vw,3rem)] font-bold rd-anim" style="animation-name: rd-hero-item; animation-duration: .8s; animation-delay: .3s">RENDARA</h2>
            <img data-splash-target="mark" src="{{ asset('images/rendara-mark.svg') }}" alt="" width="44" height="44"
                 class="w-11 h-11 rd-anim transition-transform duration-300 hover:scale-110 hover:rotate-5"
                 style="animation-name: rd-hero-icon; animation-duration: 1s; animation-delay: .8s">
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-5 md:gap-4 items-center md:items-stretch">
            <div class="col-span-1 md:col-span-2 flex flex-col justify-between gap-16 md:gap-10 md:py-1">
                <div class="hidden md:flex items-center gap-4 lg:gap-6">
                    <h1 data-splash-target="word" class="md:text-5xl lg:text-7xl xl:text-8xl font-bold leading-none rd-anim" style="animation-name: rd-hero-item; animation-duration: .8s; animation-delay: .5s">RENDARA</h1>
                    <img data-splash-target="mark" src="{{ asset('images/rendara-mark.svg') }}" alt="Logo Rendara" width="64" height="64"
                         class="w-12 h-12 lg:w-14 lg:h-14 xl:w-16 xl:h-16 rd-anim transition-transform duration-300 hover:scale-110 hover:rotate-5"
                         style="animation-name: rd-hero-icon; animation-duration: 1s; animation-delay: 1s">
                </div>

                <div class="space-y-1 sm:space-y-2 text-[clamp(1.5rem,7.5vw,1.875rem)] md:text-4xl lg:text-5xl text-right font-light text-gray-700">
                    @foreach (['cari.', 'jelajahi.', 'temukan.'] as $i => $word)
                        <div class="flex items-center justify-end gap-3 rd-anim transition-transform duration-200 hover:-translate-x-2.5"
                             style="animation-name: rd-hero-word; animation-duration: .6s; animation-delay: {{ 0.7 + $i * 0.1 }}s">
                            <span>{{ $word }}</span>
                        </div>
                    @endforeach
                </div>

                <p class="text-lg text-right hidden md:block lg:text-2xl text-gray-600 font-light rd-anim"
                   style="animation-name: rd-hero-item; animation-duration: .8s; animation-delay: .9s">
                    Temukan rental dengan mudah!
                </p>
            </div>

            <div class="relative col-span-1 md:col-span-2 flex md:items-center md:justify-end rd-anim"
                 style="animation-name: rd-hero-image; animation-duration: 1s; animation-delay: .3s">
                <div class="relative aspect-square w-full max-w-[min(100%,calc(100svh-14rem))] rounded-2xl md:rounded-3xl overflow-hidden shadow-2xl bg-[#f2efe9] transition-transform duration-300 hover:scale-105 hover:rotate-1">
                    <img src="{{ asset('images/landing/hero-map.svg') }}" alt="Ilustrasi peta mitra rental Rendara" width="800" height="800"
                         class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
                </div>
            </div>
        </div>

        <p class="mt-10 text-lg text-center hidden md:block md:text-xl lg:text-2xl text-gray-600 font-light" data-reveal style="--reveal-y: 20px">
            Cari dan jelajahi dengan peta, temukan rental mobil &amp; motor terbaik di sekitarmu
        </p>

        <p class="mt-12 text-lg text-center md:hidden text-gray-600 font-light" data-reveal style="--reveal-y: 20px">
            Temukan rental dengan mudah! Cari dan jelajahi dengan peta, temukan rental mobil &amp; motor terbaik di sekitarmu
        </p>
    </div>
</section>
