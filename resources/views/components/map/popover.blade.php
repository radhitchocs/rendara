{{-- Padanan src/components/map/MapPopover.tsx --}}
{{-- Mobile: detail tampil di bottom sheet, popover disembunyikan agar peta tidak tertutup --}}
<template x-if="isPopoverOpen && popover && selected && device !== 'mobile'">
    <div class="absolute z-[60] pointer-events-none" :style="popoverStyle()" data-testid="map-popover">
        <div class="w-[280px] sm:w-[320px] bg-map-popover p-0 px-3 sm:px-4 rounded-2xl shadow-lg border border-gray-200 text-xs relative pointer-events-auto">
            <div x-show="device !== 'mobile'" class="absolute -bottom-2 left-1/2 -translate-x-1/2 w-6 h-6 bg-map-popover border-r border-b border-gray-200 rotate-45 z-[-1]"></div>

            <button type="button"
                    @click="closePopover()"
                    class="absolute top-2 right-2 w-6 h-6 sm:w-7 sm:h-7 bg-white rounded-full hover:shadow-md flex items-center justify-center transition-all z-10"
                    aria-label="Tutup">
                <x-lucide name="x" :size="16" stroke-width="1" class="w-3.5 h-3.5 sm:w-4 sm:h-4" />
            </button>

            <div class="pt-3 sm:pt-4">
                <h3 class="font-semibold text-sm sm:text-base mb-1 pr-8 sm:pr-6 line-clamp-2" x-text="selected.name"></h3>
                <p class="mb-2 text-xs sm:text-sm line-clamp-2" x-text="selected.address"></p>

                <div class="flex flex-wrap gap-1.5 sm:gap-2 mb-2 sm:mb-3">
                    <span class="inline-flex items-center px-2 sm:px-3 py-0.5 sm:py-1 rounded-2xl bg-map-popover-badge text-black gap-2 sm:gap-3 text-xs">
                        <span x-show="selected.pin_type !== 'motorcycle'"><x-lucide name="car" :size="12" stroke-width="1.5" absolute-stroke-width class="w-2.5 h-2.5 sm:w-3 sm:h-3" /></span>
                        <span x-show="selected.pin_type === 'motorcycle'"><x-lucide name="motorbike" :size="12" stroke-width="1.5" absolute-stroke-width class="w-2.5 h-2.5 sm:w-3 sm:h-3" /></span>
                        <p x-text="typeOf(selected).label"></p>
                    </span>
                    <div class="flex items-center bg-white px-2 sm:px-3 py-0.5 sm:py-1 rounded-2xl text-xs gap-1 sm:gap-1.5" x-show="selected.min_daily_rate">
                        <span class="font-medium" x-text="formatRupiah(selected.min_daily_rate)"></span><span class="text-[10px] sm:text-xs -ml-1 sm:-ml-1.5">/hari</span>
                    </div>
                </div>
            </div>

            <div role="separator" class="bg-black h-px w-full shrink-0"></div>

            <div class="py-2 sm:py-3 flex flex-wrap gap-1.5 sm:gap-2">
                <template x-if="selected.whatsapp || selected.phone">
                    <a :href="selected.whatsapp ? whatsappUrl(selected.whatsapp) : 'tel:' + String(selected.phone).replace(/[^\d+]/g, '')" target="_blank" rel="noopener noreferrer"
                       class="flex items-center gap-1.5 sm:gap-2.5 px-2 py-1 bg-gray-50 rounded-2xl hover:shadow-md transition-all cursor-pointer text-xs">
                        <x-lucide name="phone-call" :size="12" stroke-width="1" absolute-stroke-width class="w-2.5 h-2.5 sm:w-3 sm:h-3" />
                        <span class="truncate max-w-[120px] sm:max-w-none" x-text="formatPhone(selected.whatsapp || selected.phone)"></span>
                    </a>
                </template>
                <a :href="searchUrl(selected)" target="_blank" rel="noopener noreferrer"
                   class="flex items-center gap-1.5 sm:gap-2.5 px-2 py-1 bg-gray-50 rounded-2xl hover:shadow-md transition-all cursor-pointer text-xs">
                    <x-lucide name="map-pin" :size="12" stroke-width="1" absolute-stroke-width class="w-2.5 h-2.5 sm:w-3 sm:h-3" />
                    <span>Arahkan</span>
                </a>
                <template x-if="selected.instagram">
                    <a :href="instagramUrl(selected.instagram)" target="_blank" rel="noopener noreferrer"
                       class="flex items-center gap-1.5 sm:gap-2.5 px-2 py-1 bg-gray-50 rounded-2xl hover:shadow-md transition-all cursor-pointer text-xs">
                        <x-lucide name="instagram" :size="12" stroke-width="1" absolute-stroke-width class="w-2.5 h-2.5 sm:w-3 sm:h-3" />
                        <span class="truncate max-w-[100px] sm:max-w-none" x-text="'@' + selected.instagram"></span>
                    </a>
                </template>
            </div>

            <div class="w-full flex justify-center pt-2 sm:pt-3 pb-2">
                <a :href="'/mitra/' + selected.slug" class="underline text-center cursor-pointer text-xs sm:text-sm">Lihat Lebih Detail</a>
            </div>
        </div>
    </div>
</template>
