<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'SIPinjam FIK — Peminjaman Ruang & Aset Fakultas Ilmu Komputer')</title>
    <meta name="description" content="@yield('meta_description', 'Cek ruang kosong lewat denah interaktif Gedung Giri Santika II dan ajukan peminjaman ruang serta alat FIK UPN Veteran Jawa Timur tanpa bentrok jadwal.')">

    <meta property="og:title" content="@yield('title', 'SIPinjam FIK — Peminjaman Ruang & Aset Fakultas Ilmu Komputer')">
    <meta property="og:description" content="@yield('meta_description', 'Denah interaktif dan peminjaman ruang & alat FIK tanpa bentrok jadwal.')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/logo.svg') }}">


    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">

    <style>{!! \App\Enums\StatusTone::cssVariables() !!}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @class(["antialiased bg-white text-ink", "min-h-screen flex flex-col" => ! View::hasSection("app"), "h-dvh overflow-hidden" => View::hasSection("app")])>

    @unless (View::hasSection('bare') || View::hasSection('app'))
        <x-site.nav />
    @endunless

    @if (session('success') || session('error'))
        <div class="fixed bottom-8 left-1/2 z-[200] -translate-x-1/2 px-4 w-full max-w-md"
             x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)"
             x-transition:enter="transition duration-300" x-transition:enter-start="opacity-0 translate-y-5"
             x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0 translate-y-5"
             role="alert">
            <div @class([
                'flex items-center justify-between gap-3 rounded-md px-5 py-3 text-[15px] font-medium',
                'bg-ink text-white' => session('success'),
                'bg-red-600 text-white' => session('error'),
            ])>
                <span>{{ session('success') ?? session('error') }}</span>
                <button type="button" @click="show = false" class="shrink-0 rounded p-1 hover:bg-white/10 transition-colors" aria-label="Tutup notifikasi">
                    <x-lucide name="x" class="size-4" />
                </button>
            </div>
        </div>
    @endif

    @hasSection('app')
        @yield('app')
    @else
        <main class="flex-grow">
            @yield('content')
        </main>

        <x-site.footer />
    @endif

    @stack('scripts')
</body>
</html>
