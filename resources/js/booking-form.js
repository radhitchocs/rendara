/**
 * Form pengajuan: pilih ruang/alat (satu unit pengelola per pengajuan, sama dengan aturan
 * database), cek ketersediaan langsung ke /api/availability, dan tawarkan alternatif bila bentrok.
 */
export default function bookingForm(config) {
    return {
        rooms: config.rooms,
        assets: config.assets,
        stocks: config.stocks,
        units: config.units,
        date: config.prefill.date,
        start: config.prefill.start,
        end: config.prefill.end,
        room: config.prefill.room ?? '',
        participants: config.prefill.participants ?? '',
        selectedAssets: config.prefill.assets ?? [],
        quantities: config.prefill.stocks ?? {},
        result: null,
        checking: false,
        _timer: null,

        init() {
            ['date', 'start', 'end', 'room', 'participants', 'selectedAssets', 'quantities'].forEach((key) =>
                this.$watch(key, () => this.scheduleCheck(), { deep: true }),
            );
            this.$watch('room', () => this.dropOtherUnits());
            this.scheduleCheck();
        },

        get roomData() {
            return this.rooms.find((room) => room.code === this.room) ?? null;
        },

        /** Unit pengelola pengajuan: dari ruang, atau dari alat pertama yang dipilih. */
        get unitId() {
            if (this.roomData) return this.roomData.unit_id;
            const asset = this.assets.find((a) => this.selectedAssets.includes(a.id));
            if (asset) return asset.unit_id;
            const stock = this.stocks.find((s) => Number(this.quantities[s.id]) > 0);
            return stock?.unit_id ?? null;
        },

        get unitName() {
            return this.unitId ? this.units[this.unitId] : null;
        },

        get visibleAssets() {
            return this.unitId ? this.assets.filter((a) => a.unit_id === this.unitId) : this.assets;
        },

        get visibleStocks() {
            return this.unitId ? this.stocks.filter((s) => s.unit_id === this.unitId) : this.stocks;
        },

        get overCapacity() {
            return this.roomData && Number(this.participants) > this.roomData.capacity;
        },

        get needsTwoLevels() {
            const levels = [
                this.roomData?.approval_levels ?? 1,
                ...this.assets.filter((a) => this.selectedAssets.includes(a.id)).map((a) => a.approval_levels),
            ];
            return Math.max(...levels) === 2;
        },

        dropOtherUnits() {
            if (!this.roomData) return;
            const unit = this.roomData.unit_id;
            this.selectedAssets = this.selectedAssets.filter((id) => this.assets.find((a) => a.id === id)?.unit_id === unit);
            Object.keys(this.quantities).forEach((id) => {
                if (this.stocks.find((s) => s.id === Number(id))?.unit_id !== unit) delete this.quantities[id];
            });
        },

        scheduleCheck() {
            clearTimeout(this._timer);
            this._timer = setTimeout(() => this.check(), 300);
        },

        async check() {
            const stocks = Object.fromEntries(Object.entries(this.quantities).filter(([, qty]) => Number(qty) > 0));
            if (!this.date || !this.start || !this.end || this.end <= this.start || (!this.room && !this.selectedAssets.length && !Object.keys(stocks).length)) {
                this.result = null;
                return;
            }
            const params = new URLSearchParams({ date: this.date, start: this.start, end: this.end, room: this.room, participants: this.participants || 1 });
            this.selectedAssets.forEach((id) => params.append('assets[]', id));
            Object.entries(stocks).forEach(([id, qty]) => params.append(`stocks[${id}]`, qty));

            this.checking = true;
            try {
                const response = await fetch(`${config.availabilityUrl}?${params}`, { headers: { Accept: 'application/json' } });
                this.result = response.ok ? await response.json() : null;
            } finally {
                this.checking = false;
            }
        },

        stockResult(id) {
            return this.result?.stocks?.find((s) => s.id === id) ?? null;
        },

        useRoom(code) {
            this.room = code;
        },

        useTime(slot) {
            this.start = slot.starts;
            this.end = slot.ends;
        },
    };
}
