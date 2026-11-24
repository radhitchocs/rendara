{{-- Padanan src/components/map/sidebar/UmkmDetailContent.tsx --}}
<div class="border-t bg-gradient-to-b from-gray-50 to-white px-4 sm:px-6 py-4 space-y-4" style="animation: rd-fade-down 0.3s 0.1s both" data-testid="map-detail">
    <div class="relative aspect-video overflow-hidden rounded-xl shadow-md" style="animation: rd-fade-scale 0.3s 0.15s both">
        <img :src="p.cover_url" :alt="p.name" loading="lazy" class="absolute inset-0 h-full w-full object-cover">
    </div>

    <p class="text-sm leading-relaxed" x-text="p.description"></p>

    <div class="space-y-3">
        <a :href="directionsUrl(p)" target="_blank" rel="noopener noreferrer" class="group/addr relative ml-2 flex-shrink-0 text-black transition-colors block">
            <div class="flex items-start gap-3 text-sm">
                <x-lucide name="map-pin" class="h-4.5 w-4.5 mt-0.5 flex-shrink-0" />
                <div class="flex items-center justify-between w-full">
                    <span class="leading-relaxed flex-1" x-text="p.address"></span>
                    <x-lucide name="arrow-up-right" class="h-4 w-4" />
                </div>
            </div>
            {{-- Acuan: tooltip kanan via portal; di sini di atas agar tidak terpotong panel --}}
            <x-map.tooltip side="top">Arahkan dengan Google Maps</x-map.tooltip>
        </a>
    </div>

    <div class="space-y-2" x-data="{ hoursOpen: false }">
        <button type="button" @click="hoursOpen = !hoursOpen" :aria-expanded="hoursOpen"
                class="w-full flex items-center gap-3 text-sm cursor-pointer px-0" data-testid="map-hours-toggle">
            <x-lucide name="clock" class="h-4 w-4 flex-shrink-0" />
            <div class="flex items-center justify-between w-full">
                <span>
                    <span class="capitalize mr-4" x-text="currentDayId()"></span>
                    <span :class="{ 'text-red-600': todayStatus(p.opening_hours).tone === 'red', 'text-orange-600': todayStatus(p.opening_hours).tone === 'orange' }"
                          x-text="todayStatus(p.opening_hours).text"></span><span x-text="todayStatus(p.opening_hours).suffix"></span>
                </span>
                <span class="transition-transform duration-200" :class="hoursOpen && 'rotate-180'">
                    <x-lucide name="chevrons-up-down" class="h-4 w-4" />
                </span>
            </div>
        </button>

        <div class="rd-collapse" :data-open="hoursOpen" style="transition-duration: 300ms">
            <div>
                <div class="pl-7 pt-2 space-y-2 text-sm" x-show="hoursOpen" x-transition.opacity.duration.200ms>
                    <template x-for="(day, i) in DAYS" :key="day.id">
                        <div class="flex justify-between items-center"
                             :class="day.id === currentDayId() ? 'font-medium' : 'text-gray-600'"
                             :style="`animation: rd-slide-left 0.3s ${0.1 + i * 0.03}s both`">
                            <span class="capitalize" x-text="day.label"></span>
                            <span x-text="p.opening_hours?.[day.id]?.closed ? 'Tutup' : `${p.opening_hours?.[day.id]?.open || ''} - ${p.opening_hours?.[day.id]?.close || ''}`"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-3 pt-2">
        <div class="flex gap-3" x-show="p.whatsapp || p.instagram" :class="p.instagram && !p.whatsapp ? 'flex-col' : ''">
            <template x-if="p.whatsapp">
                <a :href="whatsappUrl(p.whatsapp)" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center whitespace-nowrap text-sm font-medium transition-all h-8 rounded-md gap-1.5 px-2.5 border shadow-xs flex-1 bg-green-500 border-green-500 py-1 text-black hover:bg-green-400"
                   :class="!p.instagram && 'w-full'">
                    <x-lucide name="phone" class="h-4 w-4 mr-2 flex-shrink-0" />
                    <span class="truncate" x-text="formatPhone(p.whatsapp)"></span>
                </a>
            </template>
            <template x-if="p.instagram">
                <a :href="instagramUrl(p.instagram)" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap text-sm font-medium transition-all h-8 rounded-md px-2.5 bg-white hover:bg-gray-200 border-2 border-black text-black shadow-md"
                   :class="!p.whatsapp ? 'w-full' : 'flex-shrink-0'"
                   aria-label="Instagram">
                    <x-lucide name="instagram" class="h-4 w-4" />
                    <span class="ml-2 truncate" x-show="!p.whatsapp">Instagram</span>
                </a>
            </template>
        </div>

        <a :href="'/mitra/' + p.slug"
           class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap text-sm font-medium transition-all h-8 rounded-md px-3 w-full bg-black text-primary-foreground hover:bg-black/90 shadow-md"
           data-testid="map-cta-fleet">
            Lihat Armada
            <x-lucide name="undo" class="size-4 rotate-150" />
        </a>
    </div>
</div>
