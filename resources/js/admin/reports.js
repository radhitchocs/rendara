/**
 * Komponen Alpine halaman Laporan (dimuat Filament lewat x-load-src).
 *
 * Satu permintaan JSON per kombinasi laporan + filter; hasilnya dipakai untuk:
 * - pratinjau PDF (dibuat di browser, ditampilkan di iframe / dibuka di tab baru di HP),
 * - pratinjau Excel (`sheet`, susunan baris yang sama dengan file .xlsx),
 * - unduhan Excel (server menulis `sheet` yang sama dari query yang sama).
 */
import { NUMERIC_TYPES, columnLetter, formatValue } from './report-format.js';

const RELOAD_DELAY_MS = 350;

/** Baris data yang ditampilkan di pratinjau Excel; file .xlsx tetap berisi semua baris. */
const PREVIEW_ROWS = 500;

const ROW_HEADER_WIDTH = '2.75rem';

const toDateString = (date) =>
    `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

export function rdReport(config) {
    return {
        reports: config.reports,
        units: config.units,
        isUnitLocked: config.isUnitLocked,
        unitName: config.unitName,
        active: config.reports[0].key,
        view: 'pdf',
        filters: { start: config.defaults.start, end: config.defaults.end, unit_id: '' },
        status: 'idle',
        errorMessage: '',
        result: null,
        pdfUrl: '',
        pdfStatus: 'idle',
        isMobile: false,
        _controller: null,
        _timer: null,

        init() {
            const params = new URLSearchParams(window.location.search);
            if (this.reports.some((report) => report.key === params.get('tab'))) this.active = params.get('tab');
            if (['pdf', 'excel'].includes(params.get('view'))) this.view = params.get('view');

            const mobile = window.matchMedia('(max-width: 767px)');
            this.isMobile = mobile.matches;
            mobile.addEventListener('change', (event) => (this.isMobile = event.matches));

            ['filters.start', 'filters.end', 'filters.unit_id'].forEach((key) => this.$watch(key, () => this.schedule()));
            this.load();
        },

        destroy() {
            this._controller?.abort();
            this.revokePdf();
        },

        get current() {
            return this.reports.find((report) => report.key === this.active);
        },

        get hasRows() {
            return Boolean(this.result?.rows?.length);
        },

        get previewSheet() {
            const sheet = this.result?.sheet ?? [];
            const header = sheet.findIndex((line) => line.kind === 'header');
            return header === -1 ? sheet : sheet.slice(0, header + 1 + PREVIEW_ROWS);
        },

        get previewTruncated() {
            return (this.result?.sheet.length ?? 0) > this.previewSheet.length;
        },

        get sheetColumns() {
            const count = Math.max(this.result?.widths?.length ?? 0, ...(this.result?.sheet ?? []).map((line) => line.cells.length));
            return Array.from({ length: count }, (_, index) => columnLetter(index));
        },

        /** Lebar kolom dari server (satuan karakter, sama dengan file Excel). */
        get sheetWidths() {
            return this.sheetColumns.map((_, index) => this.result?.widths?.[index] ?? 12);
        },

        get sheetStyle() {
            return `width: calc(${ROW_HEADER_WIDTH} + ${this.sheetWidths.reduce((sum, width) => sum + width, 0)}ch)`;
        },

        /**
         * Sel satu baris pratinjau. Seperti Excel, teks meluber ke sel kosong di kanannya
         * (judul, keterangan) sehingga tidak melebarkan kolom data.
         */
        cellsOf(line) {
            const cells = [];
            const count = this.sheetColumns.length;
            for (let index = 0; index < count; index += 1) {
                const cell = line.cells[index];
                const restEmpty = line.cells.slice(index + 1).every((next) => next === undefined || next === null);
                const span = cell && !this.isNumeric(cell.t) && restEmpty ? count - index : 1;
                cells.push({
                    key: index,
                    span,
                    text: cell ? formatValue(cell.v, cell.t) : '',
                    numeric: Boolean(cell && this.isNumeric(cell.t)),
                });
                if (span > 1) break;
            }
            return cells;
        },

        select(key) {
            if (key === this.active) return;
            this.active = key;
            this.syncUrl();
            this.load();
        },

        setView(view) {
            this.view = view;
            this.syncUrl();
            if (view === 'pdf' && this.status === 'ready' && !this.pdfUrl) this.renderPdf();
        },

        setRange(range) {
            const today = new Date();
            const ranges = {
                month: [new Date(today.getFullYear(), today.getMonth(), 1), new Date(today.getFullYear(), today.getMonth() + 1, 0)],
                lastMonth: [new Date(today.getFullYear(), today.getMonth() - 1, 1), new Date(today.getFullYear(), today.getMonth(), 0)],
                days30: [new Date(today.getFullYear(), today.getMonth(), today.getDate() - 29), today],
                year: [new Date(today.getFullYear(), 0, 1), new Date(today.getFullYear(), 11, 31)],
            };
            const [start, end] = ranges[range];
            this.filters.start = toDateString(start);
            this.filters.end = toDateString(end);
        },

        syncUrl() {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', this.active);
            url.searchParams.set('view', this.view);
            window.history.replaceState(window.history.state, '', url);
        },

        schedule() {
            clearTimeout(this._timer);
            this._timer = setTimeout(() => this.load(), RELOAD_DELAY_MS);
        },

        query() {
            const params = new URLSearchParams({ start: this.filters.start, end: this.filters.end });
            if (!this.isUnitLocked && this.filters.unit_id) params.set('unit_id', this.filters.unit_id);
            return params.toString();
        },

        url(kind) {
            return `${config.urls[kind].replace('__REPORT__', this.active)}?${this.query()}`;
        },

        async load() {
            if (!this.filters.start || !this.filters.end) return;

            this._controller?.abort();
            const controller = new AbortController();
            this._controller = controller;
            this.status = 'loading';
            this.errorMessage = '';
            this.revokePdf();

            try {
                const response = await fetch(this.url('data'), {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                    signal: controller.signal,
                });

                if (response.status === 422) {
                    const body = await response.json();
                    throw new Error(Object.values(body.errors ?? {})[0]?.[0] ?? body.message);
                }
                if (!response.ok) throw new Error(`Laporan gagal dimuat (kode ${response.status}). Coba lagi.`);

                this.result = await response.json();
                this.status = 'ready';
                if (this.view === 'pdf') await this.renderPdf();
            } catch (error) {
                if (error.name === 'AbortError') return;
                this.status = 'error';
                this.errorMessage = error.message || 'Laporan gagal dimuat.';
            }
        },

        async renderPdf() {
            const result = this.result;
            this.pdfStatus = 'loading';

            try {
                const { buildPdf } = await import('./report-pdf.js');
                const blob = buildPdf(result);
                if (result !== this.result) return;
                this.revokePdf();
                this.pdfUrl = `${URL.createObjectURL(blob)}#navpanes=0&view=FitH`;
                this.pdfStatus = 'ready';
            } catch (error) {
                console.error(error);
                this.pdfStatus = 'error';
            }
        },

        revokePdf() {
            if (this.pdfUrl) URL.revokeObjectURL(this.pdfUrl.split('#')[0]);
            this.pdfUrl = '';
            this.pdfStatus = 'idle';
        },

        async downloadPdf() {
            if (!this.pdfUrl) await this.renderPdf();
            if (!this.pdfUrl) return;
            const link = document.createElement('a');
            link.href = this.pdfUrl.split('#')[0];
            link.download = `${this.result.filename}.pdf`;
            link.click();
        },

        openPdf() {
            if (this.pdfUrl) window.open(this.pdfUrl.split('#')[0], '_blank', 'noopener');
        },

        async refreshData() {
            await this.$wire.refreshViews();
            this.load();
        },

        downloadExcel() {
            window.location.href = this.url('excel');
        },

        download() {
            return this.view === 'pdf' ? this.downloadPdf() : this.downloadExcel();
        },

        format(value, type) {
            return formatValue(value, type);
        },

        isNumeric(type) {
            return NUMERIC_TYPES.includes(type);
        },
    };
}

export default rdReport;
