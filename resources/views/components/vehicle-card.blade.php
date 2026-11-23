@props(['vehicle'])

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col h-full overflow-hidden group">
    <!-- Image Area -->
    <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
        @if($vehicle->photo_path)
            <img src="{{ asset('storage/' . $vehicle->photo_path) }}" 
                 alt="{{ $vehicle->brand }} {{ $vehicle->model }}" 
                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                 loading="lazy">
        @else
            <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 text-slate-400 p-6 text-center">
                <svg class="w-16 h-16 mb-2 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 17l4-4 4 4m-4-4v9M5 7a2 2 0 012-2h10a2 2 0 012 2v3H5V7z" />
                </svg>
                <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Foto Mobil</span>
            </div>
        @endif

        <!-- Category & Type Badge -->
        <div class="absolute top-3 left-3 flex items-center gap-1.5">
            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-900/80 backdrop-blur text-white shadow-sm">
                {{ $vehicle->category->name ?? 'Armada' }}
            </span>
            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold {{ $vehicle->isMotorcycle() ? 'bg-teal-500 text-white' : 'bg-amber-500 text-slate-950' }}">
                {{ $vehicle->isMotorcycle() ? 'Motor' : 'Mobil' }}
            </span>
        </div>

        <!-- Transmission Badge -->
        <div class="absolute top-3 right-3">
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium {{ $vehicle->transmission->value === 'automatic' ? 'bg-amber-100 text-amber-900 border border-amber-300' : 'bg-slate-100 text-slate-800 border border-slate-300' }}">
                {{ $vehicle->transmission->getLabel() }}
            </span>
        </div>
    </div>

    <!-- Content Area -->
    <div class="p-5 flex-1 flex flex-col justify-between">
        <div>
            <!-- Title & Partner -->
            <div class="mb-3">
                @if($vehicle->partner)
                    <a href="{{ route('partners.show', $vehicle->partner->slug) }}" 
                       class="inline-flex items-center gap-1 mb-1.5 px-2 py-0.5 rounded-md text-[11px] font-bold text-amber-700 bg-amber-50 hover:bg-amber-100 border border-amber-200/60 transition-colors">
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span class="truncate">{{ $vehicle->partner->name }}</span>
                    </a>
                @endif
                <h3 class="text-lg font-bold text-slate-900 group-hover:text-amber-600 transition-colors line-clamp-1">
                    {{ $vehicle->brand }} {{ $vehicle->model }}
                </h3>
                <p class="text-xs text-slate-500">Tahun {{ $vehicle->year }} &bull; {{ $vehicle->fuel_type }}</p>
            </div>

            <!-- Key Specifications -->
            <div class="grid grid-cols-3 gap-2 py-3 border-y border-slate-100 text-xs text-slate-600 mb-4">
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>{{ $vehicle->seats }} Kursi</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span class="capitalize">{{ $vehicle->transmission->getLabel() }}</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    <span class="truncate">{{ $vehicle->fuel_type }}</span>
                </div>
            </div>
        </div>

        <!-- Footer / Rate & Actions -->
        <div>
            <div class="flex items-baseline justify-between mb-4">
                <span class="text-xs text-slate-500 font-medium">Tarif Sewa:</span>
                <div class="text-right">
                    <span class="text-lg font-black text-slate-900">Rp {{ number_format($vehicle->daily_rate, 0, ',', '.') }}</span>
                    <span class="text-xs text-slate-500">/hari</span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('vehicles.show', $vehicle) }}" 
                   class="inline-flex items-center justify-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                    Detail Mobil
                </a>
                <a href="{{ route('booking.create', ['vehicle_id' => $vehicle->id]) }}" 
                   class="inline-flex items-center justify-center px-3 py-2 rounded-xl text-xs font-bold text-slate-950 bg-amber-400 hover:bg-amber-500 shadow-sm transition-all active:scale-95">
                    Pesan Sekarang
                </a>
            </div>
        </div>
    </div>
</div>
