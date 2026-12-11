{{-- Menu navigasi untuk layar < 640px: tombol "Menu" + daftar tautan di bawah kepala halaman. --}}
@php
    $links = [
        ['home', 'Denah', ['home']],
        ['bookings.create', 'Ajukan peminjaman', ['bookings.create']],
        ['guide', 'Panduan', ['guide']],
    ];
@endphp
<div class="sm:hidden" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
    <button type="button" class="flex h-10 items-center gap-2 rounded-md border border-gray-400 px-3 text-[15px] font-bold text-ink hover:bg-gray-100"
            x-on:click="open = ! open" x-bind:aria-expanded="open.toString()" aria-controls="mobile-menu">
        <svg viewBox="0 0 20 20" class="h-4 w-4" aria-hidden="true" x-show="! open"><path d="M3 5h14M3 10h14M3 15h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
        <svg viewBox="0 0 20 20" class="h-4 w-4" aria-hidden="true" x-show="open" x-cloak><path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
        Menu
    </button>

    <nav id="mobile-menu" x-show="open" x-cloak aria-label="Menu utama"
         class="absolute inset-x-0 top-full z-[80] border-b-[3px] border-ink bg-white px-4 pb-4 shadow-[0_8px_16px_rgb(0_0_0/0.08)]">
        <ul class="divide-y divide-gray-300 text-[17px] font-bold">
            @foreach ($links as [$route, $label, $active])
                <li>
                    <a href="{{ route($route) }}" @class(['flex min-h-12 items-center justify-between', 'text-brand' => request()->routeIs(...$active), 'text-ink' => ! request()->routeIs(...$active)])
                       @if (request()->routeIs(...$active)) aria-current="page" @endif>{{ $label }} <span aria-hidden="true">&rarr;</span></a>
                </li>
            @endforeach
            @auth
                <li>
                    <a href="{{ route('bookings.index') }}" @class(['flex min-h-12 items-center justify-between', 'text-brand' => request()->routeIs('bookings.index', 'bookings.show'), 'text-ink' => ! request()->routeIs('bookings.index', 'bookings.show')])>Pengajuan saya <span aria-hidden="true">&rarr;</span></a>
                </li>
                @unless (auth()->user()->role->isBorrower())
                    <li><a href="/admin" class="flex min-h-12 items-center justify-between text-ink">Panel pengelola <span aria-hidden="true">&rarr;</span></a></li>
                @endunless
                <li class="pt-3">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full items-center justify-center rounded-md border border-gray-400 text-[15px] font-bold text-gray-800">Keluar ({{ auth()->user()->name }})</button>
                    </form>
                </li>
            @else
                <li class="pt-3">
                    <a href="{{ route('login') }}" class="flex min-h-11 items-center justify-center rounded-md bg-brand text-[15px] font-bold text-white">Masuk</a>
                </li>
            @endauth
        </ul>
    </nav>
</div>
