<nav class="sticky top-0 z-50 border-b bg-white/95 backdrop-blur-sm" x-data="{ open: false }">
    <div class="container mx-auto flex items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="Beranda SIPinjam FIK">
            <img src="{{ asset('images/logo.svg') }}" alt="" class="h-8 w-8">
            <span class="leading-tight">
                <span class="block text-base font-bold tracking-tight">SIPinjam <span class="text-brand">FIK</span></span>
                <span class="hidden text-[11px] text-muted-foreground sm:block">Peminjaman Ruang &amp; Aset</span>
            </span>
        </a>

        <div class="flex items-center gap-1 sm:gap-2">
            <a href="{{ route('home') }}#denah" class="hidden rounded-full px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 md:inline-flex">Denah</a>
            @if (Route::has('bookings.create'))
                <a href="{{ route('bookings.create') }}" @class([
                    'hidden rounded-full px-4 py-2 text-sm font-medium transition-all md:inline-flex',
                    'bg-ink text-white' => request()->routeIs('bookings.create'),
                    'text-gray-700 hover:bg-gray-100' => ! request()->routeIs('bookings.create'),
                ])>Ajukan</a>
            @endif
            @auth
                @if (Route::has('bookings.index'))
                    <a href="{{ route('bookings.index') }}" @class([
                        'rounded-full px-4 py-2 text-sm font-medium transition-all',
                        'bg-ink text-white' => request()->routeIs('bookings.index', 'bookings.show'),
                        'bg-gray-100 text-gray-700 hover:bg-gray-200' => ! request()->routeIs('bookings.index', 'bookings.show'),
                    ])>Pengajuan saya</a>
                @endif
                @unless (auth()->user()->role->isBorrower())
                    <a href="/admin" class="hidden rounded-full px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 sm:inline-flex">Panel</a>
                @endunless
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100" title="Keluar ({{ auth()->user()->name }})">
                        <x-lucide name="log-out" class="h-4 w-4" /><span class="sr-only">Keluar</span>
                    </button>
                </form>
            @else
                @if (Route::has('login'))
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-full bg-brand px-4 py-2 text-sm font-semibold text-white hover:bg-brand-strong">
                        <x-lucide name="log-in" class="h-4 w-4" /> Masuk
                    </a>
                @endif
            @endauth
        </div>
    </div>
</nav>
