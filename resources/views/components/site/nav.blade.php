{{-- Padanan nav halaman detail wia-umkm (src/app/[slug]/umkm-detail-client.tsx) --}}
<nav class="sticky top-0 z-50 border-b bg-white/95 backdrop-blur-sm">
    <div class="container mx-auto flex items-center justify-between gap-4 px-6 py-4">
        <a href="{{ route('home') }}" class="-my-2.5 flex items-center gap-2 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:text-gray-900">
            <x-lucide name="arrow-left" class="h-4 w-4" />
            Kembali
        </a>

        <a href="{{ route('home') }}" class="hidden sm:flex items-center gap-2" aria-label="Beranda Rendara">
            <img src="{{ asset('images/rendara-mark.svg') }}" alt="" class="h-6 w-6">
            <span class="text-base font-bold tracking-tight">RENDARA</span>
        </a>

        <div class="flex items-center gap-1 sm:gap-2">
            <a href="{{ route('map.index') }}" @class([
                'hidden md:inline-flex rounded-full px-4 py-2 text-sm font-medium transition-all',
                'bg-gray-900 text-white' => request()->routeIs('map.*'),
                'text-gray-700 hover:bg-gray-100' => ! request()->routeIs('map.*'),
            ])>Peta</a>
            <a href="{{ route('vehicles.index') }}" @class([
                'hidden md:inline-flex rounded-full px-4 py-2 text-sm font-medium transition-all',
                'bg-gray-900 text-white' => request()->routeIs('vehicles.*'),
                'text-gray-700 hover:bg-gray-100' => ! request()->routeIs('vehicles.*'),
            ])>Armada</a>
            <a href="{{ route('booking.status') }}" @class([
                'flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition-all',
                'bg-gray-900 text-white' => request()->routeIs('booking.status*'),
                'bg-gray-100 text-gray-700 hover:bg-gray-200' => ! request()->routeIs('booking.status*'),
            ])>
                <x-lucide name="receipt" class="h-4 w-4" />
                Cek Booking
            </a>
        </div>
    </div>
</nav>
