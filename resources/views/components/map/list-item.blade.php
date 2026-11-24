{{-- Padanan src/components/map/sidebar/UmkmListItem.tsx (rating diganti harga mulai) --}}
<div class="transition-colors duration-200 w-full min-w-0">
    <div class="px-4 py-4 sm:px-6">
        <div class="flex items-stretch gap-4 w-full">
            <div class="flex-shrink-0" x-show="expandedId !== p.id">
                <div class="relative w-16 h-16 rounded-2xl overflow-hidden shadow-md border border-gray-200">
                    <img :src="p.cover_url" :alt="p.name" loading="lazy" width="64" height="64" class="absolute inset-0 h-full w-full object-cover">
                </div>
            </div>

            <div class="flex-1 flex flex-col justify-between min-w-0">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex-1 min-w-0">
                            <h3 class="leading-tight truncate text-gray-900"
                                :class="expandedId === p.id ? 'text-xl font-bold' : 'text-lg font-semibold'"
                                x-text="p.name"></h3>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="inline-flex justify-center rounded-md border border-transparent py-0.5 font-medium w-fit whitespace-nowrap shrink-0 [&_svg]:size-3 overflow-hidden h-6 px-2 text-xs text-black flex items-center gap-1.5"
                                      :class="typeOf(p).color">
                                    <span x-show="p.pin_type !== 'motorcycle'" class="contents"><x-lucide name="car" ::class="expandedId === p.id ? '' : 'rotate-12'" /></span>
                                    <span x-show="p.pin_type === 'motorcycle'" class="contents"><x-lucide name="motorbike" ::class="expandedId === p.id ? '' : 'rotate-12'" /></span>
                                    <span x-text="typeOf(p).label"></span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-between items-center gap-2 text-gray-700 mt-1 relative"
                     :class="expandedId === p.id ? 'lg:pr-20' : 'lg:pr-16'">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <div class="min-w-0 truncate text-xs lg:flex-shrink-0" x-show="p.min_daily_rate">
                            Mulai <span class="font-semibold" x-text="formatRupiah(p.min_daily_rate)"></span>/hari
                        </div>
                        <div class="text-xs flex-shrink-0 text-gray-500" x-show="p.distance_km !== null && p.distance_km !== undefined" x-text="'· ' + String(p.distance_km).replace('.', ',') + ' km'"></div>
                    </div>

                    {{-- Desktop: posisi absolut seperti acuan; sheet mobile: rata kanan di dalam baris --}}
                    <div class="shrink-0 lg:absolute lg:top-1/2 lg:-translate-y-1/2" :class="expandedId === p.id ? 'lg:left-86' : 'lg:left-66'">
                        <div class="relative">
                            <template x-if="p.is_open_now">
                                <span class="absolute -top-1 -right-1 flex h-3 w-3">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                                </span>
                            </template>
                            <span class="inline-flex items-center justify-center rounded-md border font-medium w-fit whitespace-nowrap shrink-0 overflow-hidden text-xs flex items-center gap-1.5 px-2 py-1 text-black"
                                  :class="p.is_open_now ? 'border-green-500 bg-green-100' : 'bg-red-100'"
                                  x-text="p.is_open_now ? 'Buka' : 'Tutup'"
                                  data-testid="map-status"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
