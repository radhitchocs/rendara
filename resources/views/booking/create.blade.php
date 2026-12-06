@extends('layouts.app')

@section('title', 'Formulir Booking Sewa Mobil - Rendara')
@section('meta_description', 'Formulir booking rental mobil online Rendara. Pilih kendaraan, tanggal, opsi sopir, dan nikmati proses reservasi anti-bentrok.')

@section('content')
<div class="bg-white pt-12">
    <div class="max-w-4xl mx-auto px-6">
        <span class="rd-eyebrow">Reservasi Online</span>
        <h1 class="rd-title mt-2">Formulir Pemesanan</h1>
        <p class="rd-subtitle mt-3">
            Lengkapi data di bawah ini untuk mengunci slot kendaraan Anda.
        </p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-6 py-10" 
     x-data="bookingForm({
        vehicles: {{ Js::from($vehicles->map(fn($v) => [
            'id' => $v->id, 
            'name' => $v->brand . ' ' . $v->model,
            'year' => $v->year,
            'transmission' => $v->transmission->getLabel(),
            'daily_rate' => (float)$v->daily_rate,
            'category' => $v->category->name ?? 'Armada',
            'type' => $v->isMotorcycle() ? 'motorcycle' : 'car',
            'partner_id' => $v->partner_id,
            'partner_name' => $v->partner?->name,
        ])) }},
        drivers: {{ Js::from($drivers->map(fn($d) => [
            'id' => $d->id,
            'name' => $d->name,
            'daily_fee' => (float)$d->daily_fee,
            'partner_id' => $d->partner_id,
        ])) }},
        selectedVehicleId: '{{ old('vehicle_id', $selectedVehicle?->id ?? '') }}',
        selectedDriverId: '{{ old('driver_id', '') }}',
        startDate: '{{ old('start_date', $startDate ?? date('Y-m-d')) }}',
        endDate: '{{ old('end_date', $endDate ?? date('Y-m-d', strtotime('+1 day'))) }}'
     })">

    @if($errors->any())
        <div class="mb-8 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm">
            <div class="flex items-center gap-2 font-bold mb-2">
                <svg class="w-5 h-5 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <span>Mohon periksa kembali formulir Anda:</span>
            </div>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('booking.store') }}" method="POST" class="space-y-8" @submit="submitting = true">
        @csrf

        <!-- Honeypot Field (Hidden for bots) -->
        <div style="display: none !important;" aria-hidden="true">
            <label for="website_url_hp">Website HP</label>
            <input type="text" name="website_url_hp" id="website_url_hp" tabindex="-1" autocomplete="off">
        </div>

        <!-- Bagian 1: Detail Kendaraan & Jadwal -->
        <div class="rd-card p-6 sm:p-8">
            <h2 class="text-base font-bold text-gray-900 mb-6 flex items-center gap-2 border-b border-gray-100 pb-3">
                <span class="w-6 h-6 rounded-full bg-black text-white text-xs flex items-center justify-center font-medium">1</span>
                Pilih Kendaraan & Waktu Sewa
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Pilihan Mobil -->
                <div class="sm:col-span-2">
                    <label for="vehicle_id" class="rd-label">
                        Kendaraan <span class="text-red-500">*</span>
                    </label>
<x-ui.select id="vehicle_id" name="vehicle_id" items-expr="vehicleOptions" model="selectedVehicleId"
                                 :value="old('vehicle_id', $selectedVehicle?->id ?? '')"
                                 searchable placeholder="Pilih mobil atau motor" search-placeholder="Cari merek, model, mitra, atau kategori…"
                                 empty-text="Kendaraan tidak ditemukan" title="Pilih kendaraan" :error="$errors->has('vehicle_id')" />
                    @error('vehicle_id')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal Mulai -->
                <div>
                    <label for="start_date" class="rd-label">
                        Tanggal Mulai Sewa <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           id="start_date" 
                           name="start_date" 
                           x-model="startDate"
                           min="{{ date('Y-m-d') }}"
                           class="rd-input @error('start_date') border-red-500 @else border-input @enderror" 
                           required>
                    @error('start_date')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal Selesai -->
                <div>
                    <label for="end_date" class="rd-label">
                        Tanggal Pengembalian <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           id="end_date" 
                           name="end_date" 
                           x-model="endDate"
                           :min="startDate"
                           class="rd-input @error('end_date') border-red-500 @else border-input @enderror" 
                           required>
                    @error('end_date')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Preset durasi -->
                <div class="sm:col-span-2 -mt-2 flex flex-wrap items-center gap-2" role="group" aria-label="Pilih durasi cepat">
                    <span class="text-xs text-gray-500 mr-1">Durasi cepat:</span>
                    <template x-for="preset in durationPresets" :key="preset.days">
                        <button type="button"
                                @click="setDuration(preset.days)"
                                :aria-pressed="rentalDays === preset.days"
                                class="rounded-full border px-3 py-1.5 text-xs transition-all active:scale-95"
                                :class="rentalDays === preset.days ? 'border-black bg-black text-white' : 'border-gray-300 bg-white text-gray-700 hover:border-black'"
                                x-text="preset.label"></button>
                    </template>
                </div>

                <!-- Opsi Sopir -->
                <div class="sm:col-span-2">
                    <label for="driver_id" class="rd-label">
                        Layanan Sopir (Hanya untuk Mobil)
                    </label>

                    <template x-if="isMotorcycle">
                        <div class="p-3 bg-gray-50 border border-gray-200 rounded-xl text-xs text-gray-600 flex items-center gap-2">
                            <x-lucide name="motorbike" class="size-4 shrink-0" />
                            <span>Unit motor hanya tersedia untuk sewa lepas kunci tanpa sopir.</span>
                        </div>
                    </template>

                    <div x-show="!isMotorcycle">
<x-ui.select id="driver_id" name="driver_id" items-expr="driverOptions" model="selectedDriverId"
                                     :value="old('driver_id', '')" title="Layanan sopir" />
                        <p class="text-xs text-gray-500 mt-1.5">
                            <span x-show="!selectedDriverId">Lepas kunci: Wajib mengisi nomor SIM A yang masih berlaku di bawah.</span>
                            <span x-show="selectedDriverId" class="text-green-700 font-medium">Dengan sopir: Pengemudi mitra siap mendampingi perjalanan Anda.</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian 2: Data Pelanggan -->
        <div class="rd-card p-6 sm:p-8">
            <h2 class="text-base font-bold text-gray-900 mb-6 flex items-center gap-2 border-b border-gray-100 pb-3">
                <span class="w-6 h-6 rounded-full bg-black text-white text-xs flex items-center justify-center font-medium">2</span>
                Informasi Penyewa / Pelanggan
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Nama Lengkap -->
                <div>
                    <label for="name" class="rd-label">
                        Nama Lengkap (Sesuai KTP) <span class="text-red-500">*</span>
                    </label>
                    <input type="text" autocomplete="name" 
                           id="name" 
                           name="name" 
                           value="{{ old('name') }}"
                           placeholder="Contoh: Budi Santoso"
                           class="rd-input @error('name') border-red-500 @else border-input @enderror" 
                           required>
                    @error('name')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- No WhatsApp / HP -->
                <div>
                    <label for="phone" class="rd-label">
                        Nomor WhatsApp / HP Aktif <span class="text-red-500">*</span>
                    </label>
                    <input type="tel" inputmode="tel" autocomplete="tel" 
                           id="phone" 
                           name="phone" 
                           value="{{ old('phone') }}"
                           placeholder="Contoh: 081234567890"
                           class="rd-input @error('phone') border-red-500 @else border-input @enderror" 
                           required>
                    @error('phone')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- NIK (16 digit) -->
                <div>
                    <label for="nik" class="rd-label">
                        Nomor Induk Kependudukan (NIK KTP 16 Digit) <span class="text-red-500">*</span>
                    </label>
                    <input type="text" inputmode="numeric" pattern="[0-9]{16}" autocomplete="off" title="16 digit angka NIK" 
                           id="nik" 
                           name="nik" 
                           value="{{ old('nik') }}"
                           x-data
                           x-on:input="$el.value = $el.value.replace(/\D/g, '').slice(0, 16)"
                           maxlength="16"
                           minlength="16"
                           placeholder="16 Digit NIK KTP"
                           class="rd-input @error('nik') border-red-500 @else border-input @enderror font-mono" 
                           required>
                    @error('nik')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email (Opsional) -->
                <div>
                    <label for="email" class="rd-label">
                        Alamat Email (Opsional)
                    </label>
                    <input type="email" inputmode="email" autocomplete="email" 
                           id="email" 
                           name="email" 
                           value="{{ old('email') }}"
                           placeholder="nama@email.com"
                           class="rd-input @error('email') border-red-500 @else border-input @enderror">
                    @error('email')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Nomor SIM (Wajib bila sewa mobil tanpa sopir) -->
                <div class="sm:col-span-2" x-show="!selectedDriverId && !isMotorcycle">
                    <label for="driver_license_no" class="rd-label">
                        Nomor SIM A Aktif <span class="text-red-500">* (Wajib untuk Mobil Lepas Kunci)</span>
                    </label>
                    <input type="text" 
                           id="driver_license_no" 
                           name="driver_license_no" 
                           value="{{ old('driver_license_no') }}"
                           placeholder="Masukkan Nomor SIM A Anda"
                           class="rd-input @error('driver_license_no') border-red-500 @else border-input @enderror font-mono" 
                           :required="!selectedDriverId && !isMotorcycle">
                    @error('driver_license_no')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Alamat Domisili -->
                <div class="sm:col-span-2">
                    <label for="address" class="rd-label">
                        Alamat Lengkap KTP / Domisili <span class="text-red-500">*</span>
                    </label>
                    <textarea autocomplete="street-address" id="address" 
                              name="address" 
                              rows="2" 
                              placeholder="Alamat jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota"
                              class="rd-input @error('address') border-red-500 @else border-input @enderror" 
                              required>{{ old('address') }}</textarea>
                    @error('address')
                        <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Catatan Tambahan -->
                <div class="sm:col-span-2">
                    <label for="notes" class="rd-label">
                        Catatan Khusus (Opsional)
                    </label>
                    <textarea id="notes" 
                              name="notes" 
                              rows="2" 
                              placeholder="Misal: waktu jemput khusus, tujuan perjalanan luar kota, dsb."
                              class="rd-input">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Ringkasan Perhitungan Estimasi Biaya (Live Alpine.js) -->
        <div class="rounded-3xl bg-gray-50 p-6 sm:p-8 border border-gray-100">
            <h3 class="text-xl font-semibold text-gray-900 mb-4">
                Estimasi Rincian Biaya Sewa
            </h3>

            <div class="space-y-3 text-sm border-b border-gray-200 pb-5">
                <div class="flex justify-between">
                    <span class="text-gray-500">Durasi Sewa:</span>
                    <span class="font-bold text-gray-900" x-text="`${rentalDays} Hari (${formatDate(startDate)} - ${formatDate(endDate)})`"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Tarif Sewa Mobil:</span>
                    <span class="text-gray-900" x-text="`Rp ${formatRupiah(currentVehicleRate)} x ${rentalDays} Hari = Rp ${formatRupiah(currentVehicleRate * rentalDays)}`"></span>
                </div>
                <div class="flex justify-between" x-show="selectedDriverId">
                    <span class="text-gray-500">Tarif Jasa Sopir:</span>
                    <span class="text-gray-900" x-text="`Rp ${formatRupiah(currentDriverFee)} x ${rentalDays} Hari = Rp ${formatRupiah(currentDriverFee * rentalDays)}`"></span>
                </div>
            </div>

            <div class="pt-5 flex items-baseline justify-between">
                <div>
                    <span class="text-xs text-gray-700 font-medium">Total Biaya Reservasi:</span>
                    <p class="text-xs text-gray-500 mt-0.5">Dihitung otomatis via rumus PostgreSQL resmi</p>
                </div>
                <div class="text-right">
                    <span class="text-2xl sm:text-3xl font-bold text-gray-900" x-text="`Rp ${formatRupiah(grandTotal)}`"></span>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div>
            <x-ui.submit icon="arrow-right" loading-text="Mengunci jadwal…" class="py-4 text-base"
                         ::disabled="!selectedVehicleId || rentalDays < 1 || submitting">
                Konfirmasi Pemesanan &amp; Lanjut Pembayaran
            </x-ui.submit>
            <p class="text-center text-xs text-gray-500 mt-3">
                Dengan menekan tombol di atas, Anda menyetujui syarat & ketentuan sewa armada Rendara.
            </p>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function bookingForm(config) {
    return {
        vehicles: config.vehicles,
        drivers: config.drivers,
        selectedVehicleId: config.selectedVehicleId,
        selectedDriverId: config.selectedDriverId,
        startDate: config.startDate,
        endDate: config.endDate,

        rentalDays: 1,
        submitting: false,
        durationPresets: [
            { days: 1, label: '1 hari' },
            { days: 2, label: '2 hari' },
            { days: 3, label: '3 hari' },
            { days: 7, label: '1 minggu' },
        ],
        currentVehicleRate: 0,
        currentDriverFee: 0,
        grandTotal: 0,

        get currentVehicle() {
            return this.vehicles.find(v => String(v.id) === String(this.selectedVehicleId));
        },

        get isMotorcycle() {
            return this.currentVehicle?.type === 'motorcycle';
        },

        get availableDrivers() {
            if (!this.currentVehicle || this.isMotorcycle) return [];
            return this.drivers.filter(d => String(d.partner_id) === String(this.currentVehicle.partner_id));
        },

        init() {
            this.calculate();
            ['selectedVehicleId', 'selectedDriverId', 'startDate', 'endDate'].forEach((key) => this.$watch(key, () => this.calculate()));
        },

        /** Opsi dropdown kendaraan: dikelompokkan per mitra, badge tipe, harga di kanan. */
        get vehicleOptions() {
            return [...this.vehicles]
                .sort((a, b) => (a.partner_name || '').localeCompare(b.partner_name || '') || a.daily_rate - b.daily_rate)
                .map((v) => ({
                    value: String(v.id),
                    label: v.name,
                    description: `${v.category} · ${v.transmission} · ${v.year}`,
                    group: v.partner_name || 'Rendara',
                    meta: `Rp ${this.formatRupiah(v.daily_rate)}/hari`,
                    badge: v.type === 'motorcycle'
                        ? { text: 'Motor', class: 'bg-type-motorcycle' }
                        : { text: 'Mobil', class: 'bg-type-car' },
                }));
        },

        /** Opsi sopir: hanya sopir milik mitra kendaraan terpilih. */
        get driverOptions() {
            return [
                { value: '', label: 'Tanpa sopir (lepas kunci)', description: 'Wajib SIM A yang masih berlaku' },
                ...this.availableDrivers.map((d) => ({
                    value: String(d.id),
                    label: d.name,
                    description: 'Sopir mitra',
                    meta: `+ Rp ${this.formatRupiah(d.daily_fee)}/hari`,
                })),
            ];
        },

        /** Preset durasi: tanggal kembali = mulai + (n - 1) hari (durasi dihitung inklusif). */
        setDuration(days) {
            const start = this.startDate ? new Date(`${this.startDate}T00:00:00`) : new Date();
            const end = new Date(start);
            end.setDate(end.getDate() + days - 1);
            const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
            if (!this.startDate) this.startDate = iso(start);
            this.endDate = iso(end);
        },

        calculate() {
            if (this.isMotorcycle) {
                this.selectedDriverId = '';
            }

            // Calculate days inclusive (end - start + 1)
            if (this.startDate && this.endDate) {
                const start = new Date(this.startDate);
                const end = new Date(this.endDate);
                const diffTime = end - start;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                this.rentalDays = diffDays > 0 ? diffDays : 1;
            } else {
                this.rentalDays = 1;
            }

            // Find vehicle rate
            const veh = this.vehicles.find(v => String(v.id) === String(this.selectedVehicleId));
            this.currentVehicleRate = veh ? veh.daily_rate : 0;

            // Find driver fee
            const drv = this.drivers.find(d => String(d.id) === String(this.selectedDriverId));
            this.currentDriverFee = drv ? drv.daily_fee : 0;

            // Total
            this.grandTotal = (this.currentVehicleRate + this.currentDriverFee) * this.rentalDays;
        },

        formatRupiah(val) {
            return new Intl.NumberFormat('id-ID').format(val || 0);
        },

        formatDate(dateStr) {
            if (!dateStr) return '';
            const d = new Date(dateStr);
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
        }
    }
}
</script>
@endpush
