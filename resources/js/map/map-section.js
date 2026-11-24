/**
 * Komponen Alpine `mapSection` — port dari wia-umkm:
 *   src/components/layout/MapSection.tsx   (overlay awal, filter, layar penuh)
 *   src/components/map/MapSidebar.tsx      (panel daftar desktop & bottom sheet)
 *   src/components/map/MapSearchFilter.tsx (search + chip)
 *   src/components/map/MapPopover.tsx      (kartu di atas pin)
 *   src/hooks/useUmkmSidebar.ts            (scroll ke item terpilih)
 *   src/store/mapStore.ts                  (persist ke localStorage)
 * Mesin OpenLayers (map-engine.js) dimuat malas saat section mendekati viewport.
 */
import {
    CATEGORY_PALETTE,
    DAYS,
    TYPE_META,
    currentDayId,
    directionsUrl,
    formatPhone,
    formatRupiah,
    instagramUrl,
    isOpenNow,
    searchUrl,
    todayStatus,
    whatsappUrl,
} from './map-utils.js';

const STORAGE_KEY = 'rendara-map-storage';
const PERSISTED = [
    'showInitialOverlay',
    'searchQuery',
    'activeFilters',
    'mapCenter',
    'mapZoom',
    'selectedId',
    'isSidebarOpen',
    'isPopoverOpen',
    'expandedId',
];

const BOTTOM_SHEET_HEIGHT = { collapsed: 200, expanded: 0.65, full: 0.92 };

const readStore = () => {
    try {
        return JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}')?.state || {};
    } catch {
        return {};
    }
};

const deviceOf = (w) => (w < 768 ? 'mobile' : w < 1024 ? 'tablet' : 'desktop');

export default function mapSection(config) {
    const saved = readStore();

    return {
        /* ---- konfigurasi dari Blade ---- */
        dataUrl: config.dataUrl,
        tileKey: config.tileKey || null,
        center: config.center,
        zoom: config.zoom,
        minZoom: config.minZoom,
        maxZoom: config.maxZoom,
        chips: config.chips,
        eager: !!config.eager,

        /* ---- state persist (mapStore) ---- */
        showInitialOverlay: saved.showInitialOverlay ?? true,
        searchQuery: saved.searchQuery ?? '',
        activeFilters: saved.activeFilters ?? [],
        mapCenter: saved.mapCenter ?? null,
        mapZoom: saved.mapZoom ?? null,
        selectedId: saved.selectedId ?? null,
        isSidebarOpen: saved.isSidebarOpen ?? false,
        isPopoverOpen: saved.isPopoverOpen ?? false,
        expandedId: saved.expandedId ?? null,

        /* ---- state lokal ---- */
        partners: [],
        loading: true,
        loadError: false,
        engineReady: false,
        isFullscreen: false,
        isTransitioning: false,
        dims: { top: 0, left: 0, width: 0, height: 0 },
        device: deviceOf(window.innerWidth),
        viewportHeight: window.innerHeight,
        sheetState: 'collapsed',
        sheetDrag: 0,
        isDragging: false,
        popover: null,
        markerCoordinate: null,
        currentZoom: saved.mapZoom ?? config.zoom,
        shouldAnimateSidebar: true,
        hasLocatedOnce: false,
        locating: false,
        userLocation: null,
        startDate: '',
        endDate: '',
        dateOpen: false,

        /* helper untuk template */
        DAYS,
        TYPE_META,
        formatRupiah,
        formatPhone,
        whatsappUrl,
        instagramUrl,
        directionsUrl,
        searchUrl,
        isOpenNow,
        todayStatus,
        currentDayId,

        _engine: null,
        _persistTimer: null,

        init() {
            PERSISTED.forEach((key) => this.$watch(key, () => this.persist()));

            this.$watch('filtered', () => this.syncMarkers());
            this.$watch('selectedId', (id) => this.onSelectedChange(id));

            const onResize = () => {
                this.device = deviceOf(window.innerWidth);
                this.viewportHeight = window.innerHeight;
                setTimeout(() => this.updatePopover(), 10);
            };
            window.addEventListener('resize', onResize);

            this.fetchPartners();

            if (this.eager) {
                this.loadEngine();
            } else {
                const io = new IntersectionObserver(
                    (entries) => {
                        if (entries.some((e) => e.isIntersecting)) {
                            io.disconnect();
                            this.loadEngine();
                        }
                    },
                    { rootMargin: '600px 0px' },
                );
                io.observe(this.$el);
            }

            if (this.isSidebarOpen && this.device !== 'desktop') {
                this.sheetState = this.selectedId ? 'expanded' : 'collapsed';
            }
        },

        persist() {
            clearTimeout(this._persistTimer);
            this._persistTimer = setTimeout(() => {
                try {
                    const state = Object.fromEntries(PERSISTED.map((k) => [k, this[k]]));
                    localStorage.setItem(STORAGE_KEY, JSON.stringify({ state, version: 0 }));
                } catch {
                    /* storage penuh / mode privat */
                }
            }, 50);
        },

        /** Parameter server: lokasi pengguna (fn_partners_nearby) + tanggal (fn_partners_with_availability). */
        serverParams() {
            const params = {};
            if (this.userLocation) params.near = `${this.userLocation.lat},${this.userLocation.lng}`;
            if (this.startDate && this.endDate) {
                params.start_date = this.startDate;
                params.end_date = this.endDate;
            }
            return params;
        },

        get dateLabel() {
            if (!(this.startDate && this.endDate)) return 'Tanggal';
            const fmt = (d) => new Date(`${d}T00:00:00`).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
            return `${fmt(this.startDate)} – ${fmt(this.endDate)}`;
        },

        applyDates() {
            if (this.startDate && this.endDate && this.endDate < this.startDate) this.endDate = this.startDate;
            this.dateOpen = false;
            this.fetchPartners(this.serverParams());
        },

        clearDates() {
            this.startDate = '';
            this.endDate = '';
            this.dateOpen = false;
            this.fetchPartners(this.serverParams());
        },

        async fetchPartners(params = {}) {
            this.loading = true;
            this.loadError = false;
            try {
                const query = new URLSearchParams(params).toString();
                const res = await fetch(query ? `${this.dataUrl}?${query}` : this.dataUrl, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) throw new Error(`HTTP ${res.status}`);
                this.partners = await res.json();
            } catch {
                this.loadError = true;
                this.partners = [];
            } finally {
                this.loading = false;
                this.syncMarkers();
            }
        },

        async loadEngine() {
            const { createMapEngine } = await import('./map-engine.js');
            await this.waitForSize(this.$refs.map);
            this._engine = createMapEngine({
                target: this.$refs.map,
                tileKey: this.tileKey,
                center: this.mapCenter || this.center,
                zoom: this.mapZoom || this.zoom,
                minZoom: this.minZoom,
                maxZoom: this.maxZoom,
                onPopoverSelect: (partner, coordinate, fromClick) => {
                    this._fromMarkerClick = fromClick;
                    this.selectedId = partner.id;
                    this.markerCoordinate = coordinate;
                    this.isPopoverOpen = true;
                    this.updatePopover();
                },
                onMarkerClick: (partner) => {
                    this._fromMarkerClick = false;
                    this.selectedId = partner.id;
                    this.expandedId = partner.id;
                    this.scrollToItem(partner.id);
                    if (!this.isSidebarOpen) this.openSidebar();
                    else this.syncSheet();
                },
                onDeselect: () => this.closePopover(),
                onZoomChange: (z) => (this.currentZoom = z),
                onViewChange: (c, z) => {
                    this.mapCenter = c;
                    this.mapZoom = z;
                },
                onPopoverMove: () => this.updatePopover(),
            });
            this.engineReady = true;
            this.syncMarkers();
            if (this.selectedId && this.isPopoverOpen && this.selected) {
                this.markerCoordinate = this._engine.coordinateOf(this.selected);
                requestAnimationFrame(() => this.updatePopover());
            }
        },

        /** Hindari peringatan OpenLayers "map container's width or height are 0". */
        waitForSize(el) {
            if (el.offsetWidth > 0 && el.offsetHeight > 0) return Promise.resolve();
            return new Promise((resolve) => {
                const ro = new ResizeObserver(() => {
                    if (el.offsetWidth > 0 && el.offsetHeight > 0) {
                        ro.disconnect();
                        resolve();
                    }
                });
                ro.observe(el);
            });
        },

        /* ---------- data turunan ---------- */

        get filtered() {
            let list = this.partners;
            if (this.activeFilters.length > 0) {
                list = list.filter((p) =>
                    this.activeFilters.some((f) => {
                        if (f === 'type:car') return p.cars_count > 0;
                        if (f === 'type:motorcycle') return p.motorcycles_count > 0;
                        return (p.categories || []).some((c) => `cat:${c.slug}` === f);
                    }),
                );
            }
            const q = this.searchQuery.trim().toLowerCase();
            if (q) {
                list = list.filter((p) =>
                    [
                        p.name,
                        p.description,
                        p.address,
                        TYPE_META[p.pin_type]?.label,
                        ...(p.categories || []).map((c) => c.label),
                        ...(p.fleet_names || []),
                    ]
                        .filter(Boolean)
                        .some((v) => String(v).toLowerCase().includes(q)),
                );
            }
            return list;
        },

        get selected() {
            return this.selectedId ? this.partners.find((p) => p.id === this.selectedId) || null : null;
        },

        typeOf(p) {
            return TYPE_META[p?.pin_type] || TYPE_META.both;
        },

        chipColor(chip, index) {
            if (chip.id === 'type:car') return 'bg-type-car';
            if (chip.id === 'type:motorcycle') return 'bg-type-motorcycle';
            return CATEGORY_PALETTE[index % CATEGORY_PALETTE.length];
        },

        /* ---------- sinkron marker ---------- */

        syncMarkers() {
            if (!this._engine) return;
            const list = this.filtered;
            if (this.selectedId && !list.some((p) => p.id === this.selectedId) && !this.loading) {
                this.selectedId = null;
            }
            this._engine.setData(list, this.selectedId);
        },

        onSelectedChange(id) {
            if (!id) {
                this.isPopoverOpen = false;
                this.markerCoordinate = null;
                this.popover = null;
                this._engine?.clearSelection();
                this.syncSheet();
                return;
            }
            this.syncSheet();
            if (this._fromMarkerClick) return;
            const partner = this.selected;
            if (partner && this._engine) {
                setTimeout(() => this._engine.moveTo(partner), 100);
            }
        },

        updatePopover() {
            if (!this._engine || !this.isPopoverOpen || !this.markerCoordinate) {
                this.popover = null;
                return;
            }
            this.popover = this._engine.pixelOf(this.markerCoordinate);
        },

        popoverStyle() {
            if (!this.popover) return '';
            const transform = this.device === 'mobile' ? 'translate(-50%, 20px)' : 'translate(-50%, calc(-100% - 74px))';
            return `left:${this.popover.left}px;top:${this.popover.top}px;transform:${transform}`;
        },

        closePopover() {
            this.isPopoverOpen = false;
            this.selectedId = null;
            this.markerCoordinate = null;
            this.popover = null;
        },

        /* ---------- overlay, search, chip ---------- */

        showMap() {
            this.showInitialOverlay = false;
            this.activeFilters = [];
            setTimeout(() => this.locateNearest(), 100);
        },

        onOverlayInput() {
            if (this.searchQuery.trim()) {
                this.showInitialOverlay = false;
                this.activeFilters = [];
                setTimeout(() => this.locateNearest(), 100);
            }
        },

        isChipActive(id) {
            return id === 'all' ? this.activeFilters.length === 0 : this.activeFilters.includes(id);
        },

        toggleFilter(id) {
            if (id === 'all') {
                this.activeFilters = [];
                return;
            }
            this.activeFilters = this.activeFilters.includes(id)
                ? this.activeFilters.filter((f) => f !== id)
                : [...this.activeFilters, id];
        },

        clearFilters() {
            this.activeFilters = [];
        },

        /* ---------- locate / near me ---------- */

        /**
         * handleLocate() wia-umkm + geolokasi Rendara: bila izin lokasi diberikan,
         * ambil mitra terdekat (fn_partners_nearby) lalu muat ke safe zone.
         */
        locateNearest() {
            const finish = () => {
                this.closePopover();
                this._engine?.locate(this.userLocation ? [this.userLocation.lng, this.userLocation.lat] : null);
                if (!this.hasLocatedOnce) {
                    this.hasLocatedOnce = true;
                    setTimeout(() => {
                        if (!this.isSidebarOpen) this.openSidebar();
                    }, 1300);
                }
            };

            if (!('geolocation' in navigator)) return finish();

            this.locating = true;
            navigator.geolocation.getCurrentPosition(
                async (pos) => {
                    this.userLocation = { lat: pos.coords.latitude, lng: pos.coords.longitude };
                    await this.fetchPartners(this.serverParams());
                    if (this.partners.length === 0) {
                        this.userLocation = null;
                        await this.fetchPartners(this.serverParams());
                    }
                    this.locating = false;
                    finish();
                },
                () => {
                    this.locating = false;
                    finish();
                },
                { timeout: 8000, maximumAge: 60000 },
            );
        },

        onLocateControl() {
            this.locateNearest();
            if (!this.isSidebarOpen) this.openSidebar();
        },

        /* ---------- sidebar & bottom sheet ---------- */

        openSidebar() {
            this.shouldAnimateSidebar = true;
            this.isSidebarOpen = true;
            this.syncSheet();
        },

        closeSidebar() {
            this.isSidebarOpen = false;
            this.selectedId = null;
            this.shouldAnimateSidebar = true;
        },

        syncSheet() {
            if (this.device !== 'desktop' && this.isSidebarOpen) {
                this.sheetState = this.selectedId ? 'expanded' : 'collapsed';
            }
        },

        toggleItem(id) {
            const next = this.expandedId === id ? null : id;
            this.expandedId = next;
            this.selectedId = next;
            if (next) this.scrollToItem(next);
        },

        scrollToItem(id) {
            setTimeout(() => {
                const container = this.$refs.listScroll;
                const target = container?.querySelector(`[data-partner-id="${id}"]`);
                if (!container || !target) return;
                const offset =
                    target.getBoundingClientRect().top - container.getBoundingClientRect().top + container.scrollTop;
                container.scrollTo({ top: offset, behavior: 'smooth' });
            }, 350);
        },

        sheetHeight() {
            if (this.sheetState === 'collapsed') return BOTTOM_SHEET_HEIGHT.collapsed;
            const height = this.viewportHeight * BOTTOM_SHEET_HEIGHT[this.sheetState];
            // Acuan memakai tinggi viewport; pada kotak 90vh state "full" jadi lebih tinggi dari
            // kotak sehingga handle & tombol tutup terpotong. Batasi ke 92% tinggi kotak.
            const boxHeight = this.$refs.box?.clientHeight || height;
            return Math.min(height, boxHeight * BOTTOM_SHEET_HEIGHT.full);
        },

        sheetStyle() {
            return `height:${this.sheetHeight()}px;transform:translateY(${this.sheetDrag}px);` +
                (this.isDragging ? 'transition:none' : '');
        },

        startDrag(e) {
            this.isDragging = true;
            const startY = e.clientY;
            const startT = performance.now();
            let lastY = startY;
            let lastT = startT;
            let velocity = 0;
            const el = e.currentTarget;
            el.setPointerCapture?.(e.pointerId);

            const move = (ev) => {
                const dy = ev.clientY - startY;
                // dragElastic { top: 0.1, bottom: 0.3 }
                this.sheetDrag = dy < 0 ? dy * 0.1 : dy * 0.3;
                const now = performance.now();
                if (now > lastT) velocity = ((ev.clientY - lastY) / (now - lastT)) * 1000;
                lastY = ev.clientY;
                lastT = now;
            };
            const up = (ev) => {
                el.removeEventListener('pointermove', move);
                el.removeEventListener('pointerup', up);
                el.removeEventListener('pointercancel', up);
                const offset = ev.clientY - startY;
                const down = (s) => (s === 'full' ? 'expanded' : 'collapsed');
                const upward = (s) => (s === 'collapsed' ? 'expanded' : 'full');
                let next = this.sheetState;
                if (Math.abs(velocity) > 500) next = velocity > 0 ? down(next) : upward(next);
                else if (offset > 100) next = down(next);
                else if (offset < -100) next = upward(next);
                this.isDragging = false;
                this.sheetDrag = 0;
                this.sheetState = next;
            };
            el.addEventListener('pointermove', move);
            el.addEventListener('pointerup', up);
            el.addEventListener('pointercancel', up);
        },

        /* ---------- layar penuh ---------- */

        measure() {
            const rect = this.$refs.box.getBoundingClientRect();
            this.dims = { top: rect.top, left: rect.left, width: rect.width, height: rect.height };
        },

        toggleFullscreen() {
            if (!this.isFullscreen) this.measure();
            this.isTransitioning = true;
            this.isFullscreen = !this.isFullscreen;
            document.body.style.overflow = this.isFullscreen ? 'hidden' : '';
            setTimeout(() => {
                this.isTransitioning = false;
                this._engine?.updateSize();
                this.updatePopover();
            }, 800);
        },

        boxStyle() {
            if (!this.isFullscreen && !this.isTransitioning) return '';
            const d = this.dims;
            return [
                `top:${this.isFullscreen ? '0px' : d.top + 'px'}`,
                `left:${this.isFullscreen ? '0px' : d.left + 'px'}`,
                `width:${this.isFullscreen ? '100vw' : d.width + 'px'}`,
                `height:${this.isFullscreen ? '100vh' : d.height + 'px'}`,
                'transition:all 0.8s cubic-bezier(0.65, 0, 0.35, 1)',
                `border-radius:${this.isFullscreen ? '0px' : '2rem'}`,
                'will-change:transform, width, height, border-radius',
            ].join(';');
        },
    };
}
