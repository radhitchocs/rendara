@php
    $links = [
        ['home', 'Denah', ['home']],
        ['bookings.create', 'Ajukan', ['bookings.create']],
        ['guide', 'Panduan', ['guide']],
    ];
@endphp
<header class="relative border-b border-gray-300 bg-white">
    <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="SIPinjam FIK — denah">
            <img src="{{ asset('images/logo.svg') }}" alt="" class="h-7 w-7">
            <span class="whitespace-nowrap text-[17px] font-extrabold tracking-tight text-ink">SIPinjam FIK</span>
        </a>

        <nav class="hidden items-center gap-1 text-[15px] font-semibold sm:flex" aria-label="Navigasi utama">
            @foreach ($links as [$route, $label, $active])
                <a href="{{ route($route) }}" @class([
                    'px-3 py-4 border-b-[3px] whitespace-nowrap',
                    'border-brand text-ink' => request()->routeIs(...$active),
                    'border-transparent text-gray-700 hover:text-ink' => ! request()->routeIs(...$active),
                ]) @if (request()->routeIs(...$active)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            @auth
                <a href="{{ route('bookings.index') }}" @class([
                    'px-3 py-4 border-b-[3px] whitespace-nowrap',
                    'border-brand text-ink' => request()->routeIs('bookings.index', 'bookings.show'),
                    'border-transparent text-gray-700 hover:text-ink' => ! request()->routeIs('bookings.index', 'bookings.show'),
                ])>Pengajuan saya</a>
                @unless (auth()->user()->role->isBorrower())
                    <a href="/admin" class="px-3 py-4 text-gray-700 hover:text-ink">Panel</a>
                @endunless
                <form method="POST" action="{{ route('logout') }}" class="ml-1">
                    @csrf
                    <button type="submit" class="rounded-md border border-gray-300 px-3 py-1.5 text-sm font-semibold text-gray-700 hover:bg-gray-100" title="Keluar ({{ auth()->user()->name }})">Keluar</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="ml-2 rounded-md bg-ink px-4 py-2 text-sm font-bold text-white hover:bg-black">Masuk</a>
            @endauth
        </nav>

        <x-site.mobile-menu />
    </div>
</header>
