{{-- Padanan src/components/layout/HeroSection.tsx --}}
<section class="relative min-h-screen bg-white md:pt-32 flex justify-center overflow-hidden">
    <div class="relative max-w-7xl mx-auto w-full px-2 space-y-20 md:px-6">
        <div class="flex items-center justify-center md:justify-start gap-4">
            <h2 class="text-5xl md:text-8xl md:hidden font-bold rd-anim" style="animation-name: rd-hero-item; animation-duration: .8s; animation-delay: .3s">RENDARA</h2>
            <img src="{{ asset('images/rendara-mark.svg') }}" alt="" width="48" height="48"
                 class="w-12 h-12 md:hidden rd-anim transition-transform duration-300 hover:scale-110 hover:rotate-5"
                 style="animation-name: rd-hero-icon; animation-duration: 1s; animation-delay: .8s">
        </div>

        <div class="grid grid-cols-4 gap-4 items-center">
            <div class="space-y-20 col-span-3 md:col-span-2 md:space-y-40">
                <div class="flex items-center gap-6">
                    <h1 class="text-5xl md:text-8xl hidden md:block font-bold rd-anim" style="animation-name: rd-hero-item; animation-duration: .8s; animation-delay: .5s">RENDARA</h1>
                    <img src="{{ asset('images/rendara-mark.svg') }}" alt="Logo Rendara" width="64" height="64"
                         class="w-16 h-16 hidden md:block rd-anim transition-transform duration-300 hover:scale-110 hover:rotate-5"
                         style="animation-name: rd-hero-icon; animation-duration: 1s; animation-delay: 1s">
                </div>

                <div class="space-y-4">
                    <div class="space-y-2 text-3xl md:text-5xl text-right font-light text-gray-700">
                        @foreach (['cari.', 'jelajahi.', 'temukan.'] as $i => $word)
                            <div class="flex items-center justify-end gap-3 rd-anim transition-transform duration-200 hover:-translate-x-2.5"
                                 style="animation-name: rd-hero-word; animation-duration: .6s; animation-delay: {{ 0.7 + $i * 0.1 }}s">
                                <span>{{ $word }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <p class="text-lg text-right hidden md:block md:text-2xl text-gray-600 font-light rd-anim"
                   style="animation-name: rd-hero-item; animation-duration: .8s; animation-delay: .9s">
                    Temukan rental dengan mudah!
                </p>
            </div>

            <div class="relative col-span-1 -mr-40 md:col-span-2 md:mr-0 rd-anim transition-transform duration-300 hover:scale-105 hover:rotate-1"
                 style="animation-name: rd-hero-image; animation-duration: 1s; animation-delay: .3s">
                <div class="relative aspect-square rounded-3xl overflow-hidden shadow-2xl w-[150%] md:w-full bg-[#f2efe9]">
                    <img src="{{ asset('images/landing/hero-map.svg') }}" alt="Ilustrasi peta mitra rental Rendara" width="800" height="800"
                         class="absolute inset-0 h-full w-full object-cover" fetchpriority="high">
                </div>
            </div>
        </div>

        <p class="text-lg text-center hidden md:block md:text-2xl text-gray-600 font-light" data-reveal>
            Cari dan jelajahi dengan peta, temukan rental mobil &amp; motor terbaik di sekitarmu
        </p>

        <p class="text-lg text-center md:hidden md:text-2xl text-gray-600 font-light pb-16" data-reveal>
            Temukan rental dengan mudah! Cari dan jelajahi dengan peta, temukan rental mobil &amp; motor terbaik di sekitarmu
        </p>
    </div>
</section>
