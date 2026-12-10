/**
 * Komponen Alpine denah interaktif "papan informasi gedung" (situs publik & panel Filament).
 *
 * SVG dirender server dari floors.plan_json. Komponen ini mengatur lantai, waktu (strip 30 menit),
 * status ruang dari /api/floors/{id}/status, kepadatan gedung per slot (dihitung dari jadwal tiap
 * ruang via /api/rooms/{code}/timeline), daftar ruang, filter, detail + jadwal, dan zoom/geser.
 */
const OPEN_MIN = 7 * 60;
const CLOSE_MIN = 21 * 60;
const STEP = 30;
const SLOTS = (CLOSE_MIN - OPEN_MIN) / STEP;
const LIVE_REFRESH_MS = 60_000;

const STATUS_LABELS = {
    tersedia: 'Kosong',
    kuliah: 'Sedang kuliah',
    dipinjam: 'Dipinjam',
    menunggu: 'Menunggu persetujuan',
    perawatan: 'Perawatan',
    tidak_bisa: 'Tidak bisa dipinjam',
};

const STATUS_SHORT = {
    tersedia: 'Kosong',
    kuliah: 'Kuliah',
    dipinjam: 'Dipinjam',
    menunggu: 'Menunggu',
    perawatan: 'Perawatan',
    tidak_bisa: '',
};

const TYPE_EN = {
    kelas: 'Classroom',
    lab: 'Laboratory',
    seminar: 'Seminar Room',
    kantor: 'Office',
    perpustakaan: 'Library',
    toilet: 'Restroom',
    teknis: 'Technical Room',
    lainnya: 'Open Area',
};

const pad = (n) => String(n).padStart(2, '0');
const toTime = (m) => `${pad(Math.floor(m / 60))}:${pad(m % 60)}`;
const dot = (time) => (time ?? '').replace(':', '.');
const toMinutes = (time) => {
    const [h, m] = time.split(':').map(Number);
    return h * 60 + m;
};

/** Tanggal & menit saat ini dalam WIB. */
const wibNow = () => {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
        }).formatToParts(new Date()).map((p) => [p.type, p.value]),
    );
    return { date: `${parts.year}-${parts.month}-${parts.day}`, minutes: Number(parts.hour) * 60 + Number(parts.minute) };
};

const clampMinutes = (m) => Math.min(CLOSE_MIN - STEP, Math.max(OPEN_MIN, Math.floor(m / STEP) * STEP));

export default function denah(config) {
    const now = wibNow();

    return {
        floors: config.floors,
        rooms: config.rooms,
        facilities: config.facilities ?? [],
        statusUrl: config.urls.status,
        timelineUrl: config.urls.timeline,
        bookUrl: config.urls.book ?? null,
        activeFloor: config.initialFloor ?? config.floors[0]?.number ?? 1,
        date: now.date,
        minutes: clampMinutes(now.minutes),
        live: true,
        isOpen: now.minutes >= OPEN_MIN && now.minutes < CLOSE_MIN,
        loading: false,
        statuses: {},
        days: {},
        hovered: null,
        tooltip: { x: 0, y: 0 },
        isTouch: false,
        selected: null,
        sheet: null,
        filters: { capacity: '', type: '', facilities: [] },
        statusFilter: [],
        view: { scale: 1, x: 0, y: 0 },
        hours: Array.from({ length: 15 }, (_, i) => 7 + i),
        _timer: null,
        _liveTimer: null,
        _abort: null,
        _dayAbort: null,
        _pointers: new Map(),
        _pan: null,

        init() {
            this.isTouch = window.matchMedia('(hover: none)').matches;
            const params = new URLSearchParams(window.location.search);
            if (params.get('lantai') && this.floors.some((f) => String(f.number) === params.get('lantai'))) {
                this.activeFloor = Number(params.get('lantai'));
            }
            if (/^\d{4}-\d{2}-\d{2}$/.test(params.get('tanggal') ?? '')) {
                this.date = params.get('tanggal');
                this.live = false;
            }
            if (/^\d{2}:\d{2}$/.test(params.get('jam') ?? '')) {
                this.minutes = clampMinutes(toMinutes(params.get('jam')));
                this.live = false;
            }
            this.refresh();
            this.loadDay();
            if (params.get('ruang') && this.rooms[params.get('ruang')]) this.open(params.get('ruang'));
            this._liveTimer = setInterval(() => this.live && this.setNow(), LIVE_REFRESH_MS);
        },

        destroy() {
            clearInterval(this._liveTimer);
            this._abort?.abort();
            this._dayAbort?.abort();
        },

        // ---- Turunan ---------------------------------------------------------
        get floor() {
            return this.floors.find((f) => f.number === this.activeFloor);
        },

        get floorName() {
            return this.floor?.name ?? '';
        },

        get floorRooms() {
            return Object.values(this.rooms)
                .filter((room) => room.floor === this.activeFloor)
                .sort((a, b) => Number(b.is_bookable) - Number(a.is_bookable) || a.name.localeCompare(b.name, 'id', { numeric: true }));
        },

        get timeLabel() {
            return `${dot(toTime(this.minutes))}`;
        },

        get dateLabel() {
            const [y, m, d] = this.date.split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
        },

        get isToday() {
            return this.date === wibNow().date;
        },

        get nowSlot() {
            return Math.floor((wibNow().minutes - OPEN_MIN) / STEP);
        },

        get slotIndex() {
            return (this.minutes - OPEN_MIN) / STEP;
        },

        get atIso() {
            return `${this.date}T${toTime(this.minutes)}:00+07:00`;
        },

        get stageTransform() {
            return `translate(${this.view.x} ${this.view.y}) scale(${this.view.scale})`;
        },

        get tooltipStyle() {
            return `left:${this.tooltip.x}px;top:${this.tooltip.y}px`;
        },

        get hasFilters() {
            const { capacity, type, facilities } = this.filters;
            return Boolean(capacity || type || facilities.length || this.statusFilter.length);
        },

        get bookableRooms() {
            return Object.values(this.rooms).filter((room) => room.is_bookable);
        },

        /** Kepadatan gedung per slot 30 menit: porsi ruang bisa-dipinjam yang terpakai (0–1). */
        get density() {
            const rooms = this.bookableRooms;
            return Array.from({ length: SLOTS }, (_, index) => {
                if (!rooms.length) return 0;
                const start = OPEN_MIN + index * STEP;
                const used = rooms.filter((room) => this.busyAt(room.code, start)).length;
                return used / rooms.length;
            });
        },

        // ---- Waktu & data ----------------------------------------------------
        selectFloor(number) {
            if (this.activeFloor === number) return;
            this.activeFloor = number;
            this.hovered = null;
            if (this.selected && this.rooms[this.selected]?.floor !== number) this.selected = null;
            this.resetView();
            this.refresh();
        },

        setNow() {
            const current = wibNow();
            const dateChanged = current.date !== this.date;
            this.date = current.date;
            this.minutes = clampMinutes(current.minutes);
            this.live = true;
            this.refresh();
            if (dateChanged) this.loadDay();
        },

        dateChanged() {
            this.live = false;
            this.refresh();
            this.loadDay();
        },

        setSlot(index) {
            const minutes = OPEN_MIN + Math.min(SLOTS - 1, Math.max(0, index)) * STEP;
            if (minutes === this.minutes) return;
            this.minutes = minutes;
            this.refreshSoon();
        },

        stripPointer(event) {
            if (event.type === 'pointerdown') event.currentTarget.setPointerCapture?.(event.pointerId);
            else if (!event.currentTarget.hasPointerCapture?.(event.pointerId)) return;
            const box = event.currentTarget.getBoundingClientRect();
            this.setSlot(Math.floor(((event.clientX - box.left) / box.width) * SLOTS));
        },

        refreshSoon() {
            this.live = false;
            clearTimeout(this._timer);
            this._timer = setTimeout(() => this.refresh(), 120);
        },

        async refresh() {
            const floor = this.floor;
            if (!floor || !this.date) return;
            this._abort?.abort();
            const abort = new AbortController();
            this._abort = abort;
            this.loading = true;

            try {
                const url = `${this.statusUrl.replace('__FLOOR__', floor.id)}?at=${encodeURIComponent(this.atIso)}`;
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: abort.signal });
                if (!response.ok) throw new Error(response.status);
                const data = await response.json();
                this.statuses = data.rooms;
                this.isOpen = data.is_open;
            } catch (error) {
                if (error.name !== 'AbortError') console.error('Gagal memuat status denah', error);
            } finally {
                if (this._abort === abort) this.loading = false;
            }
        },

        /** Jadwal sehari semua ruang bisa-dipinjam (untuk kepadatan, hitungan per lantai, dan panel detail). */
        async loadDay() {
            this._dayAbort?.abort();
            const abort = new AbortController();
            this._dayAbort = abort;
            const date = this.date;
            const codes = [...new Set([...this.bookableRooms.map((room) => room.code), ...(this.selected ? [this.selected] : [])])];
            const days = {};

            await Promise.all(codes.map(async (code) => {
                try {
                    const url = `${this.timelineUrl.replace('__ROOM__', encodeURIComponent(code))}?date=${date}`;
                    const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: abort.signal });
                    days[code] = response.ok ? (await response.json()).items : [];
                } catch (error) {
                    if (error.name !== 'AbortError') days[code] = [];
                }
            }));

            if (this._dayAbort === abort && this.date === date) this.days = days;
        },

        busyAt(code, start) {
            return (this.days[code] ?? []).some((item) => toMinutes(item.starts) < start + STEP && toMinutes(item.ends) > start);
        },

        // ---- Status & teks ---------------------------------------------------
        statusOf(code) {
            if (!code || !this.rooms[code]) return 'tidak_bisa';
            if (!this.rooms[code].is_bookable) return 'tidak_bisa';
            if (this.statuses[code]) return this.statuses[code].status;
            const item = (this.days[code] ?? []).find((i) => toMinutes(i.starts) <= this.minutes && toMinutes(i.ends) > this.minutes);
            return item ? this.timelineStatus(item) : 'tersedia';
        },

        typeEn(code) {
            return TYPE_EN[this.rooms[code]?.type] ?? '';
        },

        statusLabel(status) {
            return STATUS_LABELS[status] ?? status;
        },

        /** Teks status lengkap, mis. "Kosong sampai 13.00" atau "Kuliah: Basis Data – s/d 10.40". */
        statusText(code) {
            if (!code || !this.rooms[code]) return '';
            const status = this.statusOf(code);
            const info = this.statuses[code] ?? {};
            if (status === 'tidak_bisa') return 'Tidak dipinjamkan';
            if (!this.isOpen) return 'Di luar jam operasional';
            if (status === 'tersedia') {
                return info.next_at ? `Kosong sampai ${dot(info.next_at)}` : 'Kosong sampai 21.00';
            }
            const prefix = { kuliah: 'Kuliah', dipinjam: 'Dipinjam', menunggu: 'Menunggu persetujuan', perawatan: 'Perawatan' }[status];
            return `${prefix}${info.label ? `: ${info.label}` : ''}${info.until ? ` – s/d ${dot(info.until)}` : ''}`;
        },

        /** Status singkat di dalam kotak ruang (menyesuaikan lebar kotak). */
        statusShort(code, width = 200) {
            const status = this.statusOf(code);
            const short = STATUS_SHORT[status] ?? '';
            if (!short || width < 120) return short;
            const info = this.statuses[code] ?? {};
            if (status === 'tersedia') return `Kosong s/d ${dot(info.next_at ?? '21:00')}`;
            return info.until ? `${short} s/d ${dot(info.until)}` : short;
        },

        ariaLabel(code) {
            const room = this.rooms[code];
            if (!room) return code;
            return `${room.name}, ${this.statusText(code)}${room.capacity ? `, kapasitas ${room.capacity}` : ''}`;
        },

        statusCount(status) {
            return this.floorRooms.filter((room) => this.statusOf(room.code) === status).length;
        },

        /** Jumlah ruang kosong pada jam terpilih di satu lantai (dari jadwal sehari). */
        freeCount(number) {
            const rooms = this.bookableRooms.filter((room) => room.floor === number);
            if (!Object.keys(this.days).length) return '';
            const free = rooms.filter((room) => !this.busyAt(room.code, this.minutes)).length;
            return `${free}/${rooms.length} kosong`;
        },

        matches(code) {
            const room = this.rooms[code];
            if (!room) return false;
            const { capacity, type, facilities } = this.filters;
            const attributeFilter = Boolean(capacity || type || facilities.length);
            if (attributeFilter) {
                if (!room.is_bookable) return false;
                if (capacity && (room.capacity ?? 0) < Number(capacity)) return false;
                if (type && room.type !== type) return false;
                if (!facilities.every((f) => room.facilities.some((x) => x.code === f))) return false;
            }
            return !this.statusFilter.length || this.statusFilter.includes(this.statusOf(code));
        },

        toggleStatus(status) {
            this.statusFilter = this.statusFilter.includes(status)
                ? this.statusFilter.filter((s) => s !== status)
                : [...this.statusFilter, status];
        },

        clearFilters() {
            this.filters = { capacity: '', type: '', facilities: [] };
            this.statusFilter = [];
        },

        roomClasses(code) {
            return {
                [`is-${this.statusOf(code)}`]: true,
                'is-selected': this.selected === code,
                'is-dim': this.hasFilters && !this.matches(code),
            };
        },

        // ---- Interaksi -------------------------------------------------------
        hover(code, event) {
            this.hovered = code;
            if (!code || !event || !this.$refs.canvas) return;
            const box = this.$refs.canvas.getBoundingClientRect();
            const point = event.clientX !== undefined && event.type !== 'focus'
                ? { x: event.clientX, y: event.clientY }
                : (() => {
                      const r = event.target.getBoundingClientRect();
                      return { x: r.left + r.width / 2, y: r.top };
                  })();
            this.tooltip = { x: Math.max(8, Math.min(point.x - box.left + 14, box.width - 260)), y: Math.min(point.y - box.top + 16, box.height - 70) };
        },

        open(code) {
            if (this._pan?.moved) return;
            if (this.rooms[code] && this.rooms[code].floor !== this.activeFloor) this.selectFloor(this.rooms[code].floor);
            this.selected = code;
            this.hovered = null;
            if (!this.days[code]) this.loadRoomDay(code);
            this.$nextTick(() => {
                const shape = this.$root.querySelector(`.dn-svg:not([style*="display: none"]) [data-code="${CSS.escape(code)}"]`);
                const stage = shape?.closest('.dn-stage');
                if (shape && stage && (stage.scrollWidth > stage.clientWidth || stage.scrollHeight > stage.clientHeight)) {
                    const box = shape.getBoundingClientRect();
                    const frame = stage.getBoundingClientRect();
                    stage.scrollBy({
                        left: box.left + box.width / 2 - (frame.left + frame.width / 2),
                        top: box.top + box.height / 2 - (frame.top + frame.height / 2),
                        behavior: 'smooth',
                    });
                }
            });
        },

        close() {
            this.selected = null;
        },

        async loadRoomDay(code) {
            const url = `${this.timelineUrl.replace('__ROOM__', encodeURIComponent(code))}?date=${this.date}`;
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            this.days = { ...this.days, [code]: response.ok ? (await response.json()).items : [] };
        },

        get timeline() {
            return this.days[this.selected] ?? [];
        },

        get timelineLoading() {
            return Boolean(this.selected) && !this.days[this.selected];
        },

        timelineStatus(item) {
            if (item.source_type === 'perawatan') return 'perawatan';
            if (item.source_type === 'kuliah') return 'kuliah';
            return item.state === 'menunggu' ? 'menunggu' : 'dipinjam';
        },

        blockStyle(item) {
            const start = Math.max(OPEN_MIN, toMinutes(item.starts));
            const end = Math.min(CLOSE_MIN, toMinutes(item.ends));
            return `top:${((start - OPEN_MIN) / (CLOSE_MIN - OPEN_MIN)) * 100}%;height:${((end - start) / (CLOSE_MIN - OPEN_MIN)) * 100}%`;
        },

        bookingLink(code) {
            const start = this.minutes;
            const end = Math.min(CLOSE_MIN, start + 120);
            const params = new URLSearchParams({ ruang: code, tanggal: this.date, mulai: toTime(start), selesai: toTime(end) });
            return `${this.bookUrl}?${params}`;
        },

        // ---- Zoom & geser ----------------------------------------------------
        zoomBy(factor, origin = { x: 500, y: 220 }) {
            const scale = Math.min(3, Math.max(1, this.view.scale * factor));
            const ratio = scale / this.view.scale;
            this.view = { scale, x: origin.x - (origin.x - this.view.x) * ratio, y: origin.y - (origin.y - this.view.y) * ratio };
            if (scale === 1) this.view = { scale: 1, x: 0, y: 0 };
        },

        resetView() {
            this.view = { scale: 1, x: 0, y: 0 };
        },

        svgPoint(event) {
            const svg = event.currentTarget;
            const point = svg.createSVGPoint();
            point.x = event.clientX;
            point.y = event.clientY;
            return point.matrixTransform(svg.getScreenCTM().inverse());
        },

        wheel(event) {
            if (!event.ctrlKey && !event.metaKey && this.view.scale === 1) return;
            event.preventDefault();
            this.zoomBy(event.deltaY < 0 ? 1.15 : 0.87, this.svgPoint(event));
        },

        panStart(event) {
            this._pointers.set(event.pointerId, this.svgPoint(event));
            if (this._pointers.size === 2) {
                const [a, b] = [...this._pointers.values()];
                this._pan = { pinch: Math.hypot(a.x - b.x, a.y - b.y), moved: true };
            } else {
                this._pan = { start: this.svgPoint(event), origin: { ...this.view }, moved: false };
            }
        },

        panMove(event) {
            if (!this._pan || !this._pointers.has(event.pointerId)) return;
            const point = this.svgPoint(event);
            this._pointers.set(event.pointerId, point);

            if (this._pointers.size === 2 && this._pan.pinch) {
                const [a, b] = [...this._pointers.values()];
                const distance = Math.hypot(a.x - b.x, a.y - b.y);
                this.zoomBy(distance / this._pan.pinch, { x: (a.x + b.x) / 2, y: (a.y + b.y) / 2 });
                this._pan.pinch = distance;
                return;
            }
            if (this.view.scale === 1 || !this._pan.start) return;
            const dx = point.x - this._pan.start.x;
            const dy = point.y - this._pan.start.y;
            if (Math.abs(dx) + Math.abs(dy) > 4) {
                this._pan.moved = true;
                event.currentTarget.setPointerCapture?.(event.pointerId);
            }
            this.view = { ...this.view, x: this._pan.origin.x + dx, y: this._pan.origin.y + dy };
        },

        panEnd(event) {
            this._pointers.delete(event.pointerId);
            if (this._pointers.size === 0) setTimeout(() => (this._pan = null), 0);
        },
    };
}

export { denah };
