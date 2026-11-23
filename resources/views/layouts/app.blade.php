<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Rendara - Sewa Mobil Aman, Nyaman, dan Terpercaya')</title>
    <meta name="description" content="@yield('meta_description', 'Layanan rental mobil harian dan mingguan lepas kunci atau dengan sopir berpengalaman di Jabodetabek. Armada terawat, harga transparan, proses booking online mudah.')">

    <!-- Open Graph SEO -->
    <meta property="og:title" content="@yield('title', 'Rendara - Sewa Mobil Aman, Nyaman, dan Terpercaya')">
    <meta property="og:description" content="@yield('meta_description', 'Layanan rental mobil harian dan mingguan lepas kunci atau dengan sopir berpengalaman di Jabodetabek.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/logo.svg') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Vite compiled Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col" x-data="{ mobileMenu: false }">

    <!-- Navbar -->
    <header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur-md border-b border-slate-800 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Brand Logo -->
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center font-extrabold text-slate-900 text-xl shadow-lg shadow-amber-500/20 group-hover:scale-105 transition-transform">
                        R
                    </div>
                    <div>
                        <span class="text-2xl font-black tracking-tight text-white">RENDARA</span>
                        <span class="hidden sm:inline-block text-xs uppercase tracking-widest text-amber-400 font-semibold ml-1.5 px-2 py-0.5 rounded bg-amber-400/10 border border-amber-400/20">Mobil & Motor</span>
                    </div>
                </a>

                <!-- Desktop Navigation -->
                <nav class="hidden md:flex items-center gap-7 text-sm font-medium">
                    <a href="{{ route('home') }}" class="hover:text-amber-400 transition-colors {{ request()->routeIs('home') ? 'text-amber-400 font-semibold' : 'text-slate-300' }}">Beranda</a>
                    <a href="{{ route('map.index') }}" class="hover:text-amber-400 transition-colors flex items-center gap-1.5 {{ request()->routeIs('map.*') ? 'text-amber-400 font-bold' : 'text-slate-300' }}">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>Peta Mitra</span>
                    </a>
                    <a href="{{ route('vehicles.index') }}" class="hover:text-amber-400 transition-colors {{ request()->routeIs('vehicles.*') ? 'text-amber-400 font-semibold' : 'text-slate-300' }}">Katalog Armada</a>
                    <a href="{{ route('home') }}#cara-sewa" class="hover:text-amber-400 text-slate-300 transition-colors">Cara Sewa</a>
                    <a href="{{ route('booking.status') }}" class="hover:text-amber-400 transition-colors {{ request()->routeIs('booking.status*') ? 'text-amber-400 font-semibold' : 'text-slate-300' }}">Cek Booking</a>
                    <a href="{{ route('home') }}#faq" class="hover:text-amber-400 text-slate-300 transition-colors">FAQ</a>
                </nav>

                <!-- Action Button -->
                <div class="hidden md:flex items-center gap-4">
                    <a href="{{ route('booking.create') }}" class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl font-semibold text-sm bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 shadow-md shadow-amber-500/20 hover:shadow-lg transition-all active:scale-95">
                        Sewa Sekarang
                    </a>
                </div>

                <!-- Mobile Menu Button -->
                <div class="flex md:hidden">
                    <button @click="mobileMenu = !mobileMenu" type="button" class="text-slate-300 hover:text-white p-2" aria-label="Toggle Navigation">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path x-show="!mobileMenu" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                            <path x-show="mobileMenu" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Dropdown -->
        <div x-show="mobileMenu" x-collapse class="md:hidden border-t border-slate-800 bg-slate-900 px-4 pt-3 pb-5 space-y-3">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-200 hover:bg-slate-800 hover:text-amber-400">Beranda</a>
            <a href="{{ route('map.index') }}" class="block px-3 py-2 rounded-lg text-base font-bold text-amber-400 hover:bg-slate-800">📍 Peta Mitra Rental</a>
            <a href="{{ route('vehicles.index') }}" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-200 hover:bg-slate-800 hover:text-amber-400">Katalog Armada</a>
            <a href="{{ route('home') }}#cara-sewa" @click="mobileMenu = false" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-200 hover:bg-slate-800 hover:text-amber-400">Cara Sewa</a>
            <a href="{{ route('booking.status') }}" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-200 hover:bg-slate-800 hover:text-amber-400">Cek Booking</a>
            <a href="{{ route('home') }}#faq" @click="mobileMenu = false" class="block px-3 py-2 rounded-lg text-base font-medium text-slate-200 hover:bg-slate-800 hover:text-amber-400">FAQ</a>
            <div class="pt-2">
                <a href="{{ route('booking.create') }}" class="block w-full text-center px-4 py-3 rounded-xl font-bold bg-amber-500 text-slate-950 shadow-md">
                    Sewa Sekarang
                </a>
            </div>
        </div>
    </header>

    <!-- Global Flash Notification Banner -->
    @if(session('success'))
        <div class="bg-emerald-500 text-white px-4 py-3 shadow-md" role="alert">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    <span class="font-medium text-sm">{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-white hover:text-emerald-100">&times;</button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-rose-600 text-white px-4 py-3 shadow-md" role="alert">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                    <span class="font-medium text-sm">{{ session('error') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-white hover:text-rose-100">&times;</button>
            </div>
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Floating WhatsApp Button -->
    <a href="https://wa.me/{{ config('rendara.contact.whatsapp') }}?text={{ urlencode('Halo Rendara, saya ingin menanyakan ketersediaan rental mobil.') }}" 
       target="_blank" 
       rel="noopener noreferrer" 
       class="fixed bottom-6 right-6 z-50 flex items-center gap-2.5 px-4 py-3 rounded-full bg-emerald-500 hover:bg-emerald-600 text-white font-semibold text-sm shadow-xl shadow-emerald-500/30 hover:scale-105 active:scale-95 transition-all group"
       title="Hubungi Kami via WhatsApp">
        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24">
            <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.771-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.299.045-.677.063-1.092-.069-.252-.08-.575-.187-.988-.365-1.739-.751-2.874-2.502-2.961-2.617-.087-.116-.708-.94-.708-1.793s.448-1.273.607-1.446c.159-.173.346-.217.462-.217l.332.007c.106.005.249-.04.39.298.144.347.491 1.2.534 1.287.043.087.072.188.014.304-.058.116-.087.188-.173.289l-.26.304c-.087.086-.177.18-.076.354.101.174.449.741.964 1.201.662.591 1.221.774 1.394.86s.274.072.376-.043c.101-.116.433-.506.549-.68.116-.173.231-.145.39-.087s1.011.477 1.184.564.289.13.332.202c.043.072.043.419-.101.824zM12 2C6.477 2 2 6.477 2 12c0 1.891.524 3.66 1.434 5.176L2 22l4.957-1.397C8.423 21.499 10.16 22 12 22c5.523 0 10-4.477 10-10S17.523 2 12 2z"/>
        </svg>
        <span class="hidden sm:inline-block">Konsultasi WA</span>
    </a>

    <!-- Footer -->
    <footer class="bg-slate-950 text-slate-400 border-t border-slate-900 pt-16 pb-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10 pb-12 border-b border-slate-900">
                <!-- Col 1: Brand & Tagline -->
                <div class="md:col-span-1 space-y-4">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-amber-500 flex items-center justify-center font-extrabold text-slate-900 text-lg">R</div>
                        <span class="text-xl font-bold tracking-tight text-white">RENDARA</span>
                    </div>
                    <p class="text-sm text-slate-400 leading-relaxed">
                        Sistem penyewaan kendaraan mobil modern dengan armada terlengkap, aman, dan harga transparan untuk kebutuhan personal, wisata, maupun dinas perusahaan.
                    </p>
                </div>

                <!-- Col 2: Navigasi Cepat -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4">Navigasi Cepat</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li><a href="{{ route('home') }}" class="hover:text-amber-400 transition-colors">Beranda Utama</a></li>
                        <li><a href="{{ route('vehicles.index') }}" class="hover:text-amber-400 transition-colors">Katalog Seluruh Armada</a></li>
                        <li><a href="{{ route('booking.create') }}" class="hover:text-amber-400 transition-colors">Formulir Booking Online</a></li>
                        <li><a href="{{ route('booking.status') }}" class="hover:text-amber-400 transition-colors">Pantau Status Sewa</a></li>
                        <li><a href="/admin" class="hover:text-amber-400 text-slate-500 transition-colors">Portal Admin / Staff</a></li>
                    </ul>
                </div>

                <!-- Col 3: Rekening Pembayaran Resmi -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4">Rekening Resmi</h4>
                    <div class="bg-slate-900 p-4 rounded-xl border border-slate-800 text-sm space-y-1.5">
                        <p class="text-xs uppercase text-slate-500 font-semibold">{{ config('rendara.bank.name') }}</p>
                        <p class="text-base font-mono font-bold text-amber-400 tracking-wider">{{ config('rendara.bank.account_number') }}</p>
                        <p class="text-xs text-slate-300">a.n. {{ config('rendara.bank.account_holder') }}</p>
                    </div>
                    <p class="text-xs text-slate-500 mt-2">Hanya lakukan transfer ke rekening resmi di atas.</p>
                </div>

                <!-- Col 4: Kontak & Alamat -->
                <div>
                    <h4 class="text-white font-semibold text-sm tracking-wider uppercase mb-4">Hubungi Kami</h4>
                    <ul class="space-y-2.5 text-sm">
                        <li class="flex items-start gap-2.5">
                            <svg class="w-5 h-5 text-amber-400 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>{{ config('rendara.contact.address') }}</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <span>{{ config('rendara.contact.phone') }}</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <svg class="w-5 h-5 text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <span>{{ config('rendara.contact.email') }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="pt-8 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 gap-4">
                <p>&copy; {{ date('Y') }} Rendara Rental Mobil. Hak Cipta Dilindungi Undang-Undang.</p>
                <p class="text-slate-600">Dikembangkan untuk Proyek Basis Data Lanjut & Pengajuan HKI.</p>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
