@props(['vehicle', 'showPartner' => true])

{{-- Kartu armada memakai kosakata kartu wia-umkm: foto rounded-xl, badge berwarna, tombol hitam --}}
@php
    $isMotorcycle = $vehicle->isMotorcycle();
    $type = $isMotorcycle
        ? ['label' => 'Motor', 'color' => 'bg-type-motorcycle', 'icon' => 'motorbike']
        : ['label' => 'Mobil', 'color' => 'bg-type-car', 'icon' => 'car'];
@endphp
<div class="group flex h-full flex-col overflow-hidden rounded-3xl border border-gray-100 bg-white shadow-sm transition-shadow hover:shadow-md">
    <a href="{{ route('vehicles.show', $vehicle) }}" class="block p-3 pb-0">
        <div class="relative aspect-video overflow-hidden rounded-2xl bg-gray-100 shadow-md">
            <img src="{{ $vehicle->photo_path ? asset('storage/'.$vehicle->photo_path) : asset($isMotorcycle ? 'images/motorcycle-placeholder.svg' : 'images/car-placeholder.svg') }}"
                 alt="{{ $vehicle->brand }} {{ $vehicle->model }}"
                 loading="lazy"
                 class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
        </div>
    </a>

    <div class="flex flex-1 flex-col justify-between gap-4 p-5">
        <div class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rd-pill {{ $type['color'] }}">
                    <x-lucide :name="$type['icon']" class="rotate-12" />
                    {{ $type['label'] }}
                </span>
                <span class="rd-pill border bg-white">{{ $vehicle->category->name ?? 'Armada' }}</span>
                <span class="rd-pill bg-gray-100">{{ $vehicle->transmission->getLabel() }}</span>
            </div>

            <h3 class="truncate text-lg font-semibold leading-tight text-gray-900">{{ $vehicle->brand }} {{ $vehicle->model }}</h3>

            <p class="text-xs text-gray-500">
                {{ $vehicle->year }} &bull; {{ $vehicle->seats }} kursi &bull; {{ $vehicle->fuel_type }}
            </p>

            @if ($showPartner && $vehicle->partner)
                <a href="{{ route('partners.show', $vehicle->partner->slug) }}" class="-my-2 flex items-center gap-1.5 py-2 text-xs text-gray-700 hover:text-gray-900">
                    <x-lucide name="map-pin" class="size-3.5 shrink-0" />
                    <span class="truncate underline-offset-2 hover:underline">{{ $vehicle->partner->name }}</span>
                </a>
            @endif
        </div>

        <div class="space-y-3">
            <div class="flex items-baseline gap-1 text-gray-700">
                <span class="text-xs">Mulai</span>
                <span class="text-lg font-bold text-gray-900">Rp {{ number_format($vehicle->daily_rate, 0, ',', '.') }}</span>
                <span class="text-xs">/hari</span>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('vehicles.show', $vehicle) }}"
                   class="inline-flex h-9 items-center justify-center rounded-md bg-gray-100 px-3 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-200">
                    Detail
                </a>
                <a href="{{ route('booking.create', ['vehicle_id' => $vehicle->id]) }}"
                   class="inline-flex h-9 items-center justify-center rounded-md bg-black px-3 text-sm font-medium text-white shadow-md transition-all hover:bg-black/90 active:scale-95">
                    Pesan
                </a>
            </div>
        </div>
    </div>
</div>
