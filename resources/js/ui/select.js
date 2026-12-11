/**
 * `rdSelect` — dropdown & dropdown pencarian (combobox) SIPinjam FIK.
 *
 * Satu komponen untuk dua mode:
 *   - searchable: false → listbox biasa (ketik huruf untuk lompat ke opsi)
 *   - searchable: true  → kotak pencarian di dalam panel, filter + sorot teks yang cocok
 *
 * Item: { value, label, description?, group?, meta?, badge?: { text, class }, disabled? }
 * Nilai disimpan di `value` (string). Pakai `x-modelable="value"` agar bisa di-`x-model`
 * dari komponen induk, atau hidden input untuk form biasa (lihat components/ui/select.blade.php).
 *
 * Aksesibilitas: pola WAI-ARIA "select-only combobox" / "combobox with listbox popup":
 * aria-expanded, aria-controls, aria-activedescendant, role=listbox/option, aria-selected.
 * Di layar < 640 px panel tampil sebagai bottom sheet.
 */

const normalize = (s) =>
    String(s ?? '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase();

const escapeHtml = (s) =>
    String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

let uid = 0;

export default function rdSelect(config = {}) {
    return {
        value: config.value == null ? '' : String(config.value),
        source: typeof config.items === 'function' ? config.items : () => config.items || [],
        searchable: !!config.searchable,
        clearable: !!config.clearable,
        placeholder: config.placeholder || 'Pilih…',
        searchPlaceholder: config.searchPlaceholder || 'Cari…',
        emptyText: config.emptyText || 'Tidak ada hasil',
        title: config.title || '',

        open: false,
        query: '',
        active: -1,
        dropUp: false,
        sheet: false,
        uid: `rds-${++uid}`,
        _typeahead: '',
        _typeaheadTimer: null,

        init() {
            // Jaga pilihan tetap valid saat daftar opsi berubah (mis. sopir mengikuti mitra kendaraan)
            this.$watch(
                () => this.items.map((i) => i.value).join('|'),
                () => {
                    if (this.value !== '' && !this.items.some((i) => i.value === this.value)) {
                        this.value = '';
                    }
                },
            );
            this.$watch('value', () => this.$dispatch('change', { value: this.value }));
            this.$watch('query', () => (this.active = this.firstEnabled()));
        },

        get items() {
            return (this.source() || []).map((i) => ({ ...i, value: i.value == null ? '' : String(i.value) }));
        },

        get selected() {
            return this.items.find((i) => i.value === this.value) || null;
        },

        get filtered() {
            const q = normalize(this.query.trim());
            if (!q) return this.items;
            return this.items.filter((i) =>
                [i.label, i.description, i.group, i.meta, i.badge?.text].some((v) => normalize(v).includes(q)),
            );
        },

        /** Baris tampilan: header grup + opsi (dengan indeks navigasi). */
        get rows() {
            const rows = [];
            let lastGroup = null;
            this.filtered.forEach((item, index) => {
                if (item.group && item.group !== lastGroup) {
                    rows.push({ type: 'group', key: `g:${item.group}:${index}`, label: item.group });
                    lastGroup = item.group;
                }
                rows.push({ type: 'option', key: `o:${item.value}`, item, index });
            });
            return rows;
        },

        get activeId() {
            return this.active >= 0 ? `${this.uid}-opt-${this.active}` : null;
        },

        firstEnabled() {
            return this.filtered.findIndex((i) => !i.disabled);
        },

        highlight(text) {
            const raw = String(text ?? '');
            const q = this.query.trim();
            if (!q) return escapeHtml(raw);
            const at = normalize(raw).indexOf(normalize(q));
            if (at < 0) return escapeHtml(raw);
            return (
                escapeHtml(raw.slice(0, at)) +
                '<mark class="rounded bg-yellow-100 px-0.5 text-inherit">' +
                escapeHtml(raw.slice(at, at + q.length)) +
                '</mark>' +
                escapeHtml(raw.slice(at + q.length))
            );
        },

        /* ---------- buka / tutup ---------- */

        toggle() {
            this.open ? this.close() : this.show();
        },

        show(initialQuery = '') {
            if (this.open || this.$el.hasAttribute('data-disabled')) return;
            this.sheet = window.innerWidth < 640;
            if (!this.sheet) {
                const rect = this.$refs.trigger.getBoundingClientRect();
                const below = window.innerHeight - rect.bottom;
                this.dropUp = below < 320 && rect.top > below;
            }
            this.query = initialQuery;
            const index = this.filtered.findIndex((i) => i.value === this.value);
            this.active = index >= 0 ? index : this.firstEnabled();
            this.open = true;
            if (this.sheet) document.body.style.overflow = 'hidden';
            // Panel baru terlihat setelah transisi dimulai; fokus di frame berikutnya
            this.$nextTick(() =>
                requestAnimationFrame(() => {
                    (this.searchable ? this.$refs.search : this.$refs.list)?.focus({ preventScroll: true });
                    this.scrollActive();
                }),
            );
        },

        close(returnFocus = true) {
            if (!this.open) return;
            this.open = false;
            this.query = '';
            if (this.sheet) document.body.style.overflow = '';
            if (returnFocus) this.$nextTick(() => this.$refs.trigger?.focus({ preventScroll: true }));
        },

        choose(item) {
            if (!item || item.disabled) return;
            this.value = item.value;
            this.close();
        },

        clear() {
            this.value = '';
            this.$refs.trigger?.focus({ preventScroll: true });
        },

        /* ---------- keyboard ---------- */

        move(delta) {
            const list = this.filtered;
            if (!list.length) return;
            let i = this.active;
            for (let step = 0; step < list.length; step++) {
                i = (i + delta + list.length) % list.length;
                if (!list[i].disabled) break;
            }
            this.active = i;
            this.scrollActive();
        },

        scrollActive() {
            this.$nextTick(() => {
                this.$refs.list?.querySelector(`[data-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' });
            });
        },

        onKeydown(e) {
            const key = e.key;

            if (!this.open) {
                if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(key)) {
                    e.preventDefault();
                    this.show();
                    if (key === 'ArrowUp') this.$nextTick(() => this.move(-1));
                } else if (this.searchable && key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                    e.preventDefault();
                    this.show(key);
                }
                return;
            }

            if (key === 'ArrowDown') {
                e.preventDefault();
                this.move(1);
            } else if (key === 'ArrowUp') {
                e.preventDefault();
                this.move(-1);
            } else if (key === 'Home' && !this.searchable) {
                e.preventDefault();
                this.active = this.firstEnabled();
                this.scrollActive();
            } else if (key === 'End' && !this.searchable) {
                e.preventDefault();
                this.active = this.filtered.length - 1;
                this.move(0);
            } else if (key === 'Enter') {
                e.preventDefault();
                this.choose(this.filtered[this.active]);
            } else if (key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                this.close();
            } else if (key === 'Tab') {
                this.close(false);
            } else if (this.searchable && key.length === 1 && e.target !== this.$refs.search && !e.ctrlKey && !e.metaKey) {
                // Ketikan sebelum kotak cari menerima fokus tetap masuk ke pencarian
                e.preventDefault();
                this.query += key;
                this.$refs.search?.focus({ preventScroll: true });
            } else if (!this.searchable && key.length === 1) {
                // Typeahead: lompat ke opsi berawalan huruf yang diketik
                clearTimeout(this._typeaheadTimer);
                this._typeahead += normalize(key);
                this._typeaheadTimer = setTimeout(() => (this._typeahead = ''), 600);
                const hit = this.filtered.findIndex((i) => normalize(i.label).startsWith(this._typeahead));
                if (hit >= 0) {
                    this.active = hit;
                    this.scrollActive();
                }
            }
        },
    };
}
