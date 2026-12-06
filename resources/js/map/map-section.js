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
    formatHours,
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

/**
 * Snap bottom sheet (< 1024 px). Acuan memakai tinggi viewport (200 px / 65% / 92%)
 * sehingga "full" melebihi kotak peta. Di sini dihitung terhadap tinggi kotak dan
 * menyisakan area pencarian di atas agar search & chip tetap bisa dipakai.
 */
const SHEET_PEEK = { mobile: 184, tablet: 200 };
const SHEET_HALF = 0.55;
const SHEET_TOP_RESERVE = { mobile: 116, tablet: 76 };
const DRAG_THRESHOLD = 6;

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
        sheetLiveHeight: null,
        isDragging: false,
        boxHeight: 0,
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
        formatHours,
        currentDayId,

        _engine: null,
        _persistTimer: null,
        _historyPushed: false,

        init() {
            PERSISTED.forEach((key) => this.$watch(key, () => this.persist()));

            this.$watch('filtered', () => this.syncMarkers());
            this.$watch('selectedId', (id) => this.onSelectedChange(id));

            const onResize = () => {
                this.device = deviceOf(window.innerWidth);
                this.viewportHeight = window.innerHeight;
                this.boxHeight = this.$refs.box?.clientHeight || 0;
                setTimeout(() => this.updatePopover(), 10);
            };
            window.addEventListener('resize', onResize);
            this.$nextTick(onResize);

            // Layar penuh: Esc dan tombol Kembali (Android/iOS) keluar dari layar penuh
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isFullscreen && !this.dateOpen) this.exitFullscreen();
            });
            window.addEventListener('popstate', () => {
                if (this._historyPushed && this.isFullscreen) {
                    this._historyPushed = false;
                    this.exitFullscreen({ fromHistory: true });
                }
            });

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
                onDeselect: () => {
                    this.closePopover();
                    if (this.device !== 'desktop') this.sheetState = 'collapsed';
                },
                safeZone: () => this.safeZone(),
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

        /** Area aman kamera; < 1024 px memperhitungkan search di atas & bottom sheet di bawah. */
        safeZone() {
            if (this.device === 'desktop') {
                return { top: 100, bottom: 100, left: 600, right: 80 };
            }
            const bottom = this.isSidebarOpen ? this.sheetHeightFor('expanded') : 80;
            return { top: SHEET_TOP_RESERVE[this.device] + 8, bottom: bottom + 24, left: 32, right: 32 };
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
            // Mobile di landing: langsung masuk mode layar penuh agar gesture peta tidak bertabrakan dengan scroll halaman
            if (this.device === 'mobile' && !this.eager && !this.isFullscreen) this.enterFullscreen();
            setTimeout(() => this.locateNearest(), this.device === 'mobile' && !this.eager ? 450 : 100);
        },

        onOverlayInput() {
            if (this.searchQuery.trim()) {
                this.showMap();
                setTimeout(() => this.$refs.searchInput?.focus({ preventScroll: true }), 500);
            }
        },

        /** Mobile di landing (bukan /peta): peta inline dikunci, ketuk untuk membuka layar penuh. */
        get mobileLocked() {
            return this.device === 'mobile' && !this.eager && !this.isFullscreen && !this.isTransitioning && !this.showInitialOverlay;
        },

        /** Kontrol peta di mobile/tablet berada tepat di atas bottom sheet. */
        controlsStyle() {
            if (this.device === 'desktop') return '';
            const sheet = this.isSidebarOpen && !this.mobileLocked && !this.showInitialOverlay ? this.currentSheetHeight() : 0;
            return `bottom:${Math.round(sheet + 16)}px;transition:bottom ${this.isDragging ? '0s' : '350ms'} cubic-bezier(0.22,1,0.36,1)`;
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

        sheetHeightFor(state) {
            const device = this.device === 'mobile' ? 'mobile' : 'tablet';
            const box = this.boxHeight || this.$refs.box?.clientHeight || this.viewportHeight;
            const full = Math.max(box - SHEET_TOP_RESERVE[device], SHEET_PEEK[device]);
            if (state === 'collapsed') return Math.min(SHEET_PEEK[device], full);
            if (state === 'expanded') return Math.min(Math.round(box * SHEET_HALF), full);
            return full;
        },

        currentSheetHeight() {
            return this.isDragging && this.sheetLiveHeight !== null ? this.sheetLiveHeight : this.sheetHeightFor(this.sheetState);
        },

        sheetStyle() {
            return `height:${Math.round(this.currentSheetHeight())}px;` + (this.isDragging ? 'transition:none' : '');
        },

        /** Gesture daftar: di state "full" daftar digulir biasa; selain itu seluruh sheet ikut diseret. */
        listTouchAction() {
            return this.sheetState === 'full' ? 'pan-y' : 'none';
        },

        /** Ketuk header: peek ⇄ setengah. */
        toggleSheet() {
            this.sheetState = this.sheetState === 'collapsed' ? 'expanded' : 'collapsed';
        },

        /**
         * Seret sheet dari mana saja (kecuali daftar saat "full"). Tinggi mengikuti jari 1:1,
         * lalu snap ke peek / setengah / penuh berdasar kecepatan (> 500 px/s) atau jarak (> 60 px).
         */
        onSheetPointerDown(e) {
            if (e.pointerType === 'mouse' && e.button !== 0) return;
            if (this.sheetState === 'full' && e.target.closest('[data-sheet-list]')) return;

            const startY = e.clientY;
            const startHeight = this.sheetHeightFor(this.sheetState);
            const min = this.sheetHeightFor('collapsed') * 0.85;
            const max = this.sheetHeightFor('full');
            let lastY = startY;
            let lastT = performance.now();
            let velocity = 0;
            let dragging = false;

            const move = (ev) => {
                const dy = ev.clientY - startY;
                if (!dragging) {
                    if (Math.abs(dy) < DRAG_THRESHOLD) return;
                    dragging = true;
                    this.isDragging = true;
                }
                ev.preventDefault();
                this.sheetLiveHeight = Math.min(max, Math.max(min, startHeight - dy));
                const now = performance.now();
                if (now > lastT) velocity = ((ev.clientY - lastY) / (now - lastT)) * 1000;
                lastY = ev.clientY;
                lastT = now;
            };

            const up = (ev) => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', up);
                window.removeEventListener('pointercancel', up);
                if (!dragging) return;

                // Jangan teruskan "klik" setelah menyeret
                const swallow = (ce) => {
                    ce.stopPropagation();
                    ce.preventDefault();
                };
                window.addEventListener('click', swallow, { capture: true, once: true });
                setTimeout(() => window.removeEventListener('click', swallow, { capture: true }), 50);

                const order = ['collapsed', 'expanded', 'full'];
                const offset = ev.clientY - startY;
                let index = order.indexOf(this.sheetState);
                if (Math.abs(velocity) > 500) index += velocity > 0 ? -1 : 1;
                else if (offset > 60) index -= 1;
                else if (offset < -60) index += 1;
                // Seret jauh: pilih snap terdekat dengan tinggi akhir
                if (Math.abs(offset) > 220) {
                    const h = this.sheetLiveHeight;
                    index = order.reduce((best, st, i) =>
                        Math.abs(this.sheetHeightFor(st) - h) < Math.abs(this.sheetHeightFor(order[best]) - h) ? i : best, 0);
                }
                this.sheetState = order[Math.max(0, Math.min(2, index))];
                this.isDragging = false;
                this.sheetLiveHeight = null;
            };

            window.addEventListener('pointermove', move, { passive: false });
            window.addEventListener('pointerup', up);
            window.addEventListener('pointercancel', up);
        },

        /* ---------- layar penuh ---------- */

        measure() {
            const rect = this.$refs.slot.getBoundingClientRect();
            this.dims = { top: rect.top, left: rect.left, width: rect.width, height: rect.height };
        },

        toggleFullscreen() {
            this.isFullscreen ? this.exitFullscreen() : this.enterFullscreen();
        },

        /**
         * Kotak peta "lepas" dari alur halaman (placeholder menjaga tinggi section) lalu
         * dianimasikan dari posisinya ke 100vw×100dvh — kurva & durasi sama dengan acuan.
         */
        enterFullscreen() {
            if (this.isFullscreen || this.isTransitioning) return;
            this.measure();
            this.isTransitioning = true; // fixed di posisi semula
            this.lockPage(true);
            if (this.device !== 'desktop') {
                history.pushState({ rendaraMapFullscreen: true }, '');
                this._historyPushed = true;
            }
            requestAnimationFrame(() =>
                requestAnimationFrame(() => {
                    this.isFullscreen = true;
                    this.afterTransition();
                }),
            );
        },

        exitFullscreen({ fromHistory = false } = {}) {
            if (!this.isFullscreen) return;
            if (!fromHistory && this._historyPushed) {
                this._historyPushed = false;
                history.back(); // popstate tidak lagi memanggil exit karena flag sudah false
            }
            this.measure();
            this.isTransitioning = true;
            this.isFullscreen = false;
            this.afterTransition(() => this.lockPage(false));
        },

        afterTransition(done) {
            clearTimeout(this._fsTimer);
            this._fsTimer = setTimeout(() => {
                this.isTransitioning = false;
                this.$nextTick(() => {
                    this.boxHeight = this.$refs.box?.clientHeight || 0;
                    this._engine?.updateSize();
                    this.updatePopover();
                    done?.();
                });
            }, 820);
        },

        lockPage(locked) {
            document.body.style.overflow = locked ? 'hidden' : '';
            document.documentElement.style.overscrollBehavior = locked ? 'none' : '';
        },

        boxStyle() {
            if (!this.isFullscreen && !this.isTransitioning) return '';
            const d = this.dims;
            const full = this.isFullscreen;
            return [
                `top:${full ? '0px' : d.top + 'px'}`,
                `left:${full ? '0px' : d.left + 'px'}`,
                `width:${full ? '100vw' : d.width + 'px'}`,
                full ? 'height:100vh;height:100dvh' : `height:${d.height}px`,
                'transition:top .8s cubic-bezier(0.65, 0, 0.35, 1),left .8s cubic-bezier(0.65, 0, 0.35, 1),width .8s cubic-bezier(0.65, 0, 0.35, 1),height .8s cubic-bezier(0.65, 0, 0.35, 1),border-radius .8s cubic-bezier(0.65, 0, 0.35, 1)',
                `border-radius:${full ? '0px' : getComputedStyle(this.$refs.slot).getPropertyValue('--box-radius') || '2rem'}`,
            ].join(';');
        },

        /** Placeholder menjaga tinggi section saat kotak berposisi fixed (mencegah halaman meloncat). */
        slotStyle() {
            return this.isFullscreen || this.isTransitioning ? `height:${this.dims.height}px` : '';
        },
    };
}
