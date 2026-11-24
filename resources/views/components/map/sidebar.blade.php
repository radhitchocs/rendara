{{-- Padanan src/components/map/MapSidebar.tsx (desktop: panel mengambang, <1024: bottom sheet) --}}
<template x-if="isSidebarOpen && !showInitialOverlay">
    <div>
        {{-- Desktop --}}
        <template x-if="device === 'desktop'">
            <aside class="absolute left-4 md:left-10 top-16 h-[calc(94%-5rem)] w-full max-w-[450px] bg-white shadow-2xl rounded-2xl flex flex-col overflow-hidden border border-gray-200 z-[70]"
                   :style="shouldAnimateSidebar ? 'animation: rd-sidebar-in 0.45s cubic-bezier(0.22, 1, 0.36, 1) both' : ''"
                   @animationend.self="shouldAnimateSidebar = false"
                   aria-label="Daftar Rental"
                   data-testid="map-sidebar">
                <div class="relative flex-shrink-0 border-b border-gray-100">
                    <x-map.list-header />
                    <button type="button"
                            @click="closeSidebar()"
                            class="absolute top-3 right-3 w-8 h-8 flex items-center justify-center rounded-full hover:bg-gray-100 transition-colors duration-200 group z-10"
                            aria-label="Tutup sidebar"
                            data-testid="map-sidebar-close">
                        <x-lucide name="x" :size="18" class="size-[18px] text-gray-600 group-hover:text-gray-900" />
                    </button>
                </div>
                <div x-ref="listScroll" class="relative flex-1 overflow-y-auto overflow-x-hidden rd-scroll">
                    <x-map.list />
                </div>
            </aside>
        </template>

        {{-- Mobile & tablet: bottom sheet --}}
        <template x-if="device !== 'desktop'">
            <div>
                <div x-show="sheetState === 'expanded' || sheetState === 'full'"
                     x-transition.opacity.duration.200ms
                     class="absolute inset-0 bg-black/30 z-[65]"
                     @click="sheetState = 'collapsed'"
                     data-testid="map-sheet-backdrop"></div>

                <aside class="absolute bottom-0 left-0 right-0 bg-white rounded-t-3xl shadow-2xl flex flex-col overflow-hidden border-t border-gray-200 z-[70] transition-[height,transform] duration-[350ms] ease-[cubic-bezier(0.22,1,0.36,1)]"
                       :class="device === 'tablet' && 'max-w-2xl mx-auto'"
                       :style="sheetStyle()"
                       :data-state="sheetState"
                       aria-label="Daftar Rental"
                       data-testid="map-sheet">
                    <div class="flex-shrink-0 pt-3 pb-2 flex items-center justify-center cursor-grab active:cursor-grabbing touch-none"
                         @pointerdown="startDrag($event)"
                         data-testid="map-sheet-handle">
                        <div class="bg-gray-300 rounded-full h-1.5" :class="device === 'tablet' ? 'w-16' : 'w-12'"></div>
                    </div>

                    <div class="relative flex-shrink-0 border-b border-gray-100 touch-none"
                         :class="device === 'tablet' ? 'px-6 pb-4' : 'px-4 pb-3'"
                         @pointerdown="$event.target.closest('button') || startDrag($event)">
                        <x-map.list-header />
                        <button type="button"
                                @click="closeSidebar()"
                                class="absolute top-0 z-10 flex items-center justify-center rounded-full hover:bg-gray-100 active:bg-gray-200 transition-colors duration-200 group"
                                :class="device === 'tablet' ? 'right-4 w-9 h-9' : 'right-3 w-8 h-8'"
                                aria-label="Tutup sidebar">
                            <x-lucide name="x" :size="18" class="size-[18px] text-gray-600 group-hover:text-gray-900" />
                        </button>
                    </div>

                    <div x-ref="listScroll" class="relative flex-1 overflow-y-auto overflow-x-hidden rd-scroll">
                        <div :class="device === 'tablet' ? 'pb-8 px-2' : 'pb-6'">
                            <x-map.list />
                        </div>
                    </div>
                </aside>
            </div>
        </template>
    </div>
</template>
