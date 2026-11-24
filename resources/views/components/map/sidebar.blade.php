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

        {{-- Mobile & tablet: bottom sheet (snap peek / setengah / penuh, seret di mana saja) --}}
        <template x-if="device !== 'desktop' && !mobileLocked">
            <aside class="absolute bottom-0 left-0 right-0 bg-white rounded-t-3xl shadow-[0_-8px_30px_rgba(0,0,0,0.12)] flex flex-col overflow-hidden border-t border-gray-200 z-[70] transition-[height] duration-[350ms] ease-[cubic-bezier(0.22,1,0.36,1)]"
                   :class="device === 'tablet' && 'max-w-2xl mx-auto'"
                   :style="sheetStyle()"
                   :data-state="sheetState"
                   @pointerdown="onSheetPointerDown($event)"
                   aria-label="Daftar Rental"
                   data-testid="map-sheet">
                <button type="button"
                        @click="toggleSheet()"
                        class="flex-shrink-0 pt-3 pb-2 flex items-center justify-center cursor-grab active:cursor-grabbing touch-none w-full"
                        :aria-label="sheetState === 'collapsed' ? 'Perbesar daftar' : 'Perkecil daftar'"
                        :aria-expanded="sheetState !== 'collapsed'"
                        data-testid="map-sheet-handle">
                    <span class="block bg-gray-300 rounded-full h-1.5" :class="device === 'tablet' ? 'w-16' : 'w-12'"></span>
                </button>

                <div class="relative flex-shrink-0 border-b border-gray-100 touch-none"
                     :class="device === 'tablet' ? 'px-6 pb-4' : 'px-4 pb-3'"
                     @click="$event.target.closest('button') || toggleSheet()">
                    <x-map.list-header />
                    <button type="button"
                            @click="closeSidebar()"
                            class="absolute top-0 z-10 flex items-center justify-center rounded-full hover:bg-gray-100 active:bg-gray-200 transition-colors duration-200 group"
                            :class="device === 'tablet' ? 'right-4 w-9 h-9' : 'right-3 w-8 h-8'"
                            aria-label="Tutup sidebar">
                        <x-lucide name="x" :size="18" class="size-[18px] text-gray-600 group-hover:text-gray-900" />
                    </button>
                </div>

                <div x-ref="listScroll" data-sheet-list
                     class="relative flex-1 overflow-y-auto overflow-x-hidden overscroll-contain rd-scroll"
                     :style="`touch-action:${listTouchAction()}`">
                    <div :class="device === 'tablet' ? 'pb-8 px-2' : 'pb-[max(1.5rem,env(safe-area-inset-bottom))]'">
                        <x-map.list />
                    </div>
                </div>
            </aside>
        </template>
    </div>
</template>
