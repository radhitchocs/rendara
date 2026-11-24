{{--
    Isi accordion MapSidebar.tsx (SidebarContent).
    `display: table; min-width: 100%` meniru viewport ScrollArea radix di acuan: lebar
    daftar ikut melebar mengikuti konten terlebar (mis. pr-10 detail), sehingga chevron
    dan padding kanan bisa terpotong panel persis seperti acuan. Hanya untuk panel desktop;
    di bottom sheet (< 1024 px) daftar selebar sheet agar tidak ada bagian yang terpotong.
--}}
<div class="w-full lg:table lg:min-w-full">
<div class="divide-y divide-gray-100">
    {{-- Loading: skeleton (components/ui/skeleton.tsx) --}}
    <template x-if="loading">
        <div aria-busy="true" data-testid="map-loading">
            <template x-for="i in 4" :key="i">
                <div class="px-6 py-4 flex items-stretch gap-4">
                    <div class="bg-accent animate-pulse rounded-2xl w-16 h-16 shrink-0"></div>
                    <div class="flex-1 space-y-2 py-1">
                        <div class="bg-accent animate-pulse rounded-md h-5 w-3/4"></div>
                        <div class="bg-accent animate-pulse rounded-md h-5 w-20"></div>
                        <div class="bg-accent animate-pulse rounded-md h-3 w-1/2"></div>
                    </div>
                </div>
            </template>
        </div>
    </template>

    <template x-if="!loading && loadError">
        <div class="flex flex-col items-center justify-center p-12 text-center" style="animation: rd-fade-scale 0.3s both">
            <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                <x-lucide name="circle-alert" class="h-10 w-10 text-gray-400" />
            </div>
            <p class="text-gray-600 font-medium">Gagal memuat data rental</p>
            <button type="button" @click="fetchPartners(serverParams())" class="mt-4 rounded-full bg-black px-6 py-2 text-sm text-white hover:bg-gray-700 transition-colors">Coba lagi</button>
        </div>
    </template>

    <template x-if="!loading && !loadError && filtered.length === 0">
        <x-map.empty-state />
    </template>

    <template x-for="p in (loading ? [] : filtered)" :key="p.id">
        <div class="border-0 min-w-0" :data-partner-id="p.id">
            <h3 class="flex min-w-0">
                <button type="button"
                        @click="toggleItem(p.id)"
                        :aria-expanded="expandedId === p.id"
                        :data-state="expandedId === p.id ? 'open' : 'closed'"
                        class="focus-visible:border-ring focus-visible:ring-ring/50 flex flex-1 min-w-0 items-start justify-between gap-4 rounded-md text-left text-sm font-medium transition-all outline-none focus-visible:ring-[3px] hover:bg-gray-50 active:bg-gray-100 data-[state=open]:bg-gray-50 p-0 cursor-pointer"
                        data-testid="map-list-item">
                    <x-map.list-item />
                    <x-lucide name="chevron-down" class="text-muted-foreground pointer-events-none size-4 shrink-0 translate-y-2 -translate-x-6 transition-transform duration-200" ::class="expandedId === p.id && 'rotate-180'" />
                </button>
            </h3>
            <div class="rd-collapse text-sm" :data-open="expandedId === p.id">
                <div>
                    <div class="pt-0 pb-0 lg:pr-10">
                        <template x-if="expandedId === p.id">
                            <x-map.detail-content />
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
</div>
