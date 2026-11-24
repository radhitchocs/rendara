<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Rendara - Sewa Mobil & Motor dari Mitra Rental Terdekat')</title>
    <meta name="description" content="@yield('meta_description', 'Cari, jelajahi, dan temukan mitra rental mobil dan motor terdekat lewat peta interaktif. Harga transparan, booking online mudah.')">

    <meta property="og:title" content="@yield('title', 'Rendara - Sewa Mobil & Motor dari Mitra Rental Terdekat')">
    <meta property="og:description" content="@yield('meta_description', 'Cari, jelajahi, dan temukan mitra rental mobil dan motor terdekat lewat peta interaktif.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/logo.svg') }}">

    @hasSection('splash')
        {{-- Putuskan splash sebelum render pertama (sekali per sesi; dilewati bila "kurangi gerakan") --}}
        <script>
            (function () {
                try {
                    var d = document.documentElement;
                    if (sessionStorage.getItem('rd-splash') || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                    d.classList.add('rd-splash-on');
                    setTimeout(function () { d.classList.remove('rd-splash-on'); }, 6000);
                } catch (e) {}
            })();
        </script>
    @endif

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-white text-black min-h-screen flex flex-col">
    @hasSection('splash')
        <x-site.splash />
    @endif

    @unless (View::hasSection('bare'))
        <x-site.nav />
    @endunless

    @if (session('success') || session('error'))
        <div class="fixed bottom-8 left-1/2 z-[200] -translate-x-1/2 px-4 w-full max-w-md"
             x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
             x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-y-5"
             x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0 translate-y-5"
             role="alert">
            <div @class([
                'flex items-center justify-between gap-3 rounded-full px-6 py-3 text-sm shadow-lg',
                'bg-gray-900 text-white' => session('success'),
                'bg-red-600 text-white' => session('error'),
            ])>
                <span>{{ session('success') ?? session('error') }}</span>
                <button type="button" @click="show = false" class="shrink-0 rounded-full p-1 hover:bg-white/10 transition-colors" aria-label="Tutup notifikasi">
                    <x-lucide name="x" class="size-4" />
                </button>
            </div>
        </div>
    @endif

    <main class="flex-grow">
        @yield('content')
    </main>

    <x-site.footer />

    @stack('scripts')
</body>
</html>
