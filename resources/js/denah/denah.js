/**
 * Komponen Alpine denah interaktif (situs publik & panel Filament).
 *
 * SVG dirender server dari floors.plan_json; komponen ini hanya mengatur lantai aktif, waktu
 * (tanggal + slider 30 menit), status ruang dari /api/floors/{id}/status, panel detail + jadwal,
 * filter ruang, tooltip, dan zoom/geser (termasuk pinch di HP).
 */
const OPEN_MIN = 7 * 60;
const CLOSE_MIN = 21 * 60;
const STEP = 30;
const LIVE_REFRESH_MS = 60_000;

const STATUS_LABELS = {
    tersedia: 'Tersedia',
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

const pad = (n) => String(n).padStart(2, '0');

/** Tanggal & menit saat ini dalam WIB, dibulatkan ke bawah per 30 menit. */
const wibNow = () => {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
        }).formatToParts(new Date()).map((p) => [p.type, p.value]),
    );
    return { date: `${parts.year}-${parts.month}-${parts.day}`, minutes: Number(parts.hour) * 60 + Number(parts.minute) };
};

const clampMinutes = (m) => Math.min(CLOSE_MIN - STEP, Math.max(OPEN_MIN, Math.floor(m / STEP) * STEP));
const toTime = (m) => `${pad(Math.floor(m / 60))}:${pad(m % 60)}`;

export default function denah(config) {
    const now = wibNow();

    return {
        floors: config.floors,
        rooms: config.rooms,
        statusUrl: config.urls.status,
        timelineUrl: config.urls.timeline,
        availableUrl: config.urls.available,
        bookUrl: config.urls.book ?? null,
        activeFloor: config.initialFloor ?? config.floors[0]?.number ?? 1,
        date: now.date,
        minutes: clampMinutes(now.minutes),
        live: true,
        isOpen: true,
        loading: false,
        statuses: {},
        hovered: null,
        tooltip: { x: 0, y: 0 },
        isTouch: false,
        selected: null,
        timeline: [],
        timelineLoading: false,
        filtersOpen: false,
        filters: { capacity: '', type: '', from: '', to: '', facilities: [] },
        matches: null,
        filterError: '',
        view: { scale: 1, x: 0, y: 0 },
        slots: Array.from({ length: (CLOSE_MIN - OPEN_MIN) / STEP + 1 }, (_, i) => toTime(OPEN_MIN + i * STEP)),
        _timer: null,
        _liveTimer: null,
        _abort: null,
        _pointers: new Map(),
        _pan: null,

        init() {
            this.isTouch = window.matchMedia('(hover: none)').matches;
            const params = new URLSearchParams(window.location.search);
            if (params.get('lantai') && this.floors.some((f) => String(f.number) === params.get('lantai'))) {
                this.activeFloor = Number(params.get('lantai'));
            }
            if (!now.minutes || now.minutes < OPEN_MIN || now.minutes >= CLOSE_MIN) this.isOpen = false;
            this.refresh();
            this._liveTimer = setInterval(() => this.live && this.setNow(), LIVE_REFRESH_MS);
        },

        destroy() {
            clearInterval(this._liveTimer);
            this._abort?.abort();
        },

        get floor() {
            return this.floors.find((f) => f.number === this.activeFloor);
        },

        get floorName() {
            return this.floor ? `${this.floor.name}` : '';
        },

        get timeLabel() {
            return `${toTime(this.minutes).replace(':', '.')} WIB`;
        },

        get dateLabel() {
            const [y, m, d] = this.date.split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' });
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

        selectFloor(number) {
            if (this.activeFloor === number) return;
            this.activeFloor = number;
            this.hovered = null;
            this.resetView();
            this.refresh();
        },

        setNow() {
            const current = wibNow();
            this.date = current.date;
            this.minutes = clampMinutes(current.minutes);
            this.live = true;
            this.refresh();
        },

        refreshSoon() {
            this.live = false;
            clearTimeout(this._timer);
            this._timer = setTimeout(() => this.refresh(), 150);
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
                this.statuses = { ...this.statuses, ...data.rooms };
                this.isOpen = data.is_open;
                if (this.selected) this.loadTimeline();
            } catch (error) {
                if (error.name !== 'AbortError') console.error('Gagal memuat status denah', error);
            } finally {
                if (this._abort === abort) this.loading = false;
            }
        },

        statusOf(code) {
            if (!code || !this.rooms[code]) return 'tidak_bisa';
            return this.statuses[code]?.status ?? (this.rooms[code].is_bookable ? 'tersedia' : 'tidak_bisa');
        },

        statusLabel(status) {
            return STATUS_LABELS[status] ?? status;
        },

        statusShort(code) {
            return STATUS_SHORT[this.statusOf(code)] ?? '';
        },

        detailLine(code) {
            const status = this.statuses[code];
            if (!status) return '';
            if (status.label) return `${status.label}${status.until ? ` · sampai ${status.until.replace(':', '.')}` : ''}`;
            if (status.next_at && this.statusOf(code) === 'tersedia') return `Kosong sampai ${status.next_at.replace(':', '.')} (${status.next_label})`;
            return '';
        },

        ariaLabel(code) {
            const room = this.rooms[code];
            if (!room) return code;
            const detail = this.detailLine(code);
            return `${room.name}, ${this.statusLabel(this.statusOf(code))}${detail ? `, ${detail}` : ''}${room.capacity ? `, kapasitas ${room.capacity}` : ''}`;
        },

        roomClasses(code) {
            return {
                [`is-${this.statusOf(code)}`]: true,
                'is-selected': this.selected === code,
                'is-dim': this.matches !== null && !this.matches.has(code),
                'is-match': this.matches !== null && this.matches.has(code),
            };
        },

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
            this.tooltip = { x: Math.min(point.x - box.left + 14, box.width - 220), y: point.y - box.top + 14 };
        },

        open(code) {
            if (this._pan?.moved) return;
            this.selected = code;
            this.loadTimeline();
        },

        close() {
            this.selected = null;
        },

        async loadTimeline() {
            const room = this.rooms[this.selected];
            if (!room) return;
            this.timelineLoading = true;
            try {
                const url = `${this.timelineUrl.replace('__ROOM__', encodeURIComponent(room.code))}?date=${this.date}`;
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                this.timeline = response.ok ? (await response.json()).items : [];
            } finally {
                this.timelineLoading = false;
            }
        },

        timelineStatus(item) {
            if (item.source_type === 'perawatan') return 'perawatan';
            if (item.source_type === 'kuliah') return 'kuliah';
            return item.state === 'menunggu' ? 'menunggu' : 'dipinjam';
        },

        bookingLink(code) {
            const start = this.minutes;
            const end = Math.min(CLOSE_MIN, start + 120);
            const params = new URLSearchParams({ ruang: code, tanggal: this.date, mulai: toTime(start), selesai: toTime(end) });
            return `${this.bookUrl}?${params}`;
        },

        matchCount(floorNumber) {
            if (!this.matches) return '';
            return [...this.matches].filter((code) => this.rooms[code]?.floor === floorNumber).length;
        },

        async applyFilters() {
            this.filterError = '';
            const { capacity, type, from, to, facilities } = this.filters;
            let candidates = Object.values(this.rooms).filter(
                (room) =>
                    room.is_bookable &&
                    (!capacity || (room.capacity ?? 0) >= Number(capacity)) &&
                    (!type || room.type === type) &&
                    facilities.every((code) => room.facilities.some((f) => f.code === code)),
            );

            if (from || to) {
                if (!from || !to || to <= from) {
                    this.filterError = 'Isi jam mulai dan selesai dengan benar.';
                    return;
                }
                const params = new URLSearchParams({ date: this.date, from, to });
                const response = await fetch(`${this.availableUrl}?${params}`, { headers: { Accept: 'application/json' } });
                const free = new Set(response.ok ? (await response.json()).codes : []);
                candidates = candidates.filter((room) => free.has(room.code));
            }

            this.matches = new Set(candidates.map((room) => room.code));
            const floors = new Set(candidates.map((room) => room.floor));
            if (candidates.length && !floors.has(this.activeFloor)) this.selectFloor(candidates[0].floor);
        },

        clearFilters() {
            this.filters = { capacity: '', type: '', from: '', to: '', facilities: [] };
            this.matches = null;
            this.filterError = '';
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
