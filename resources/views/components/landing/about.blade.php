{{-- Padanan src/components/layout/AboutSection.tsx (+ cara kerja ringkas) --}}
@php
    $features = [
        [
            'title' => 'Mobil untuk Segala Urusan',
            'description' => 'Dari city car irit hingga MPV dan SUV lega, temukan mobil yang pas untuk mudik, wisata, atau urusan kantor!',
            'image' => 'images/landing/feature-car.svg',
        ],
        [
            'title' => 'Motor Lincah',
            'description' => 'Butuh gerak cepat di tengah kota? Sewa motor matic, bebek, sampai trail dari rental terdekat dan jadikan langgananmu!',
            'image' => 'images/landing/feature-motorcycle.svg',
        ],
        [
            'title' => 'Atau Punya Usaha Rental?',
            'description' => 'Gabungkan rental anda dan jangkau lebih banyak pelanggan! Gratis, tanpa komisi, dan membantu mengembangkan bisnis anda.',
            'image' => 'images/landing/feature-partner.svg',
        ],
    ];
    $steps = [
        ['title' => 'Cari di peta', 'description' => 'Temukan mitra rental terdekat dan lihat armadanya.'],
        ['title' => 'Pilih armada', 'description' => 'Tentukan kendaraan dan tanggal sewa, harga langsung terlihat.'],
        ['title' => 'Booking & transfer', 'description' => 'Isi data, transfer ke rekening mitra, unggah bukti. Selesai!'],
    ];
    $joinUrl = 'https://wa.me/'.config('rendara.admin_whatsapp').'?text='.rawurlencode('Halo Admin Rendara, saya ingin mendaftarkan usaha rental saya sebagai mitra.');
@endphp
<section id="cara-kerja" class="relative overflow-x-clip min-h-screen bg-gradient-to-b from-white via-gray-50 to-white py-20 md:py-32">
    <div class="max-w-7xl mx-auto px-4 md:px-6">
        <div class="text-center mb-16 md:mb-24 space-y-4" data-reveal>
            <h2 class="text-4xl md:text-6xl font-bold text-gray-900">
                Apa saja yang bisa kamu sewa?
            </h2>
            <p class="text-lg md:text-xl text-gray-600 font-light max-w-2xl mx-auto">
                Cari dan temui beragam mitra rental di sekitarmu, mulai dari mobil keluarga, motor matic, dan macam-macam lainnya.
            </p>
        </div>

        <div class="space-y-24 md:space-y-32">
            @foreach ($features as $index => $feature)
                @php $isEven = $index % 2 === 0; @endphp
                <div class="grid md:grid-cols-2 gap-8 md:gap-12 items-center {{ $isEven ? '' : 'md:grid-flow-dense' }}" data-reveal style="--reveal-y: 60px">
                    <div class="space-y-6 {{ $isEven ? 'md:pr-8' : 'md:pl-8 md:col-start-2' }}">
                        <h3 class="text-3xl md:text-4xl font-bold text-gray-900" data-reveal style="--reveal-y: 0; --reveal-x: {{ $isEven ? '-20px' : '20px' }}; --reveal-duration: .6s; --reveal-delay: .2s">
                            {{ $feature['title'] }}
                        </h3>
                        <p class="text-lg md:text-xl text-gray-600 font-light leading-relaxed" data-reveal style="--reveal-y: 0; --reveal-x: {{ $isEven ? '-20px' : '20px' }}; --reveal-duration: .6s; --reveal-delay: .3s">
                            {{ $feature['description'] }}
                        </p>
                        @if ($index === 2)
                            <a href="{{ $joinUrl }}" target="_blank" rel="noopener noreferrer"
                               class="inline-block px-8 py-4 bg-black text-white text-lg font-medium rounded-full shadow-lg hover:shadow-xl transition-[scale,translate,box-shadow] duration-200 hover:scale-105 hover:-translate-y-0.5 active:scale-95"
                               data-reveal style="--reveal-y: 20px; --reveal-duration: .6s; --reveal-delay: .4s">
                                Gabung Sekarang!
                            </a>
                        @endif
                    </div>

                    <div class="relative {{ $isEven ? '' : 'md:col-start-1 md:row-start-1' }}" data-reveal style="--reveal-y: 0; --reveal-scale: .9; --reveal-duration: .6s">
                        <div class="group relative aspect-[4/3] rounded-3xl overflow-hidden shadow-2xl transition-transform duration-[400ms] hover:scale-105 {{ $isEven ? 'hover:rotate-2' : 'hover:-rotate-2' }}">
                            <div class="absolute inset-0 bg-gradient-to-br from-gray-700/20 to-black/20 z-10 opacity-0 transition-opacity duration-300 group-hover:opacity-100"></div>
                            <img src="{{ asset($feature['image']) }}" alt="{{ $feature['title'] }}" loading="lazy" width="800" height="600" class="absolute inset-0 h-full w-full object-cover">
                        </div>
                        <div class="absolute -top-4 -right-4 w-24 h-24 bg-gradient-to-br from-gray-700 to-black rounded-full opacity-20 blur-2xl animate-pulse"></div>
                        <div class="absolute -bottom-4 -left-4 w-32 h-32 bg-gradient-to-br from-gray-700 to-black rounded-full opacity-20 blur-2xl animate-pulse [animation-delay:1s]"></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-24 md:mt-32 grid gap-10 md:grid-cols-3 text-center" data-reveal>
            @foreach ($steps as $i => $step)
                <div class="space-y-2">
                    <p class="text-5xl font-light text-gray-300">{{ $i + 1 }}</p>
                    <h3 class="text-xl font-bold text-gray-900">{{ $step['title'] }}</h3>
                    <p class="text-gray-600 font-light">{{ $step['description'] }}</p>
                </div>
            @endforeach
        </div>

        <div class="text-center mt-20 md:mt-32" data-reveal>
            <a href="#map-section"
               class="inline-block px-8 py-4 bg-black text-white w-60 text-lg font-medium rounded-full shadow-lg hover:shadow-xl transition-[scale,translate,box-shadow] duration-200 hover:scale-105 hover:-translate-y-0.5 active:scale-95"
               data-testid="landing-explore">
                <span class="flex justify-center items-center">
                    Cari Rental
                    <x-lucide name="map-pin" class="ml-6 size-6" />
                </span>
            </a>
        </div>
    </div>
</section>
