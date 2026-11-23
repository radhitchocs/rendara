@extends('layouts.app')

@section('title', 'Formulir Booking Sewa Mobil - Rendara')
@section('meta_description', 'Formulir booking rental mobil online Rendara. Pilih kendaraan, tanggal, opsi sopir, dan nikmati proses reservasi anti-bentrok.')

@section('content')
<div class="bg-slate-900 text-white py-10 border-b border-slate-800">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-widest text-amber-400">Reservasi Online</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold mt-1">Formulir Pemesanan Rental Mobil</h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-1">
            Lengkapi data di bawah ini untuk mengunci slot kendaraan Anda.
        </p>
    </div>
</div>

<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10" 
     x-data="bookingForm({
        vehicles: {{ Js::from($vehicles->map(fn($v) => [
            'id' => $v->id, 
            'name' => ($v->isMotorcycle() ? '[MOTOR] ' : '[MOBIL] ') . $v->brand . ' ' . $v->model . ($v->partner ? ' (' . $v->partner->name . ')' : ''),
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
        <div class="mb-8 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
            <div class="flex items-center gap-2 font-bold mb-2">
                <svg class="w-5 h-5 text-rose-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                <span>Mohon periksa kembali formulir Anda:</span>
            </div>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('booking.store') }}" method="POST" class="space-y-8">
        @csrf

        <!-- Honeypot Field (Hidden for bots) -->
        <div style="display: none !important;" aria-hidden="true">
            <label for="website_url_hp">Website HP</label>
            <input type="text" name="website_url_hp" id="website_url_hp" tabindex="-1" autocomplete="off">
        </div>

        <!-- Bagian 1: Detail Kendaraan & Jadwal -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="w-6 h-6 rounded-full bg-amber-500 text-slate-950 text-xs flex items-center justify-center font-bold">1</span>
                Pilih Kendaraan & Waktu Sewa
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Pilihan Mobil -->
                <div class="sm:col-span-2">
                    <label for="vehicle_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Pilih Unit Mobil <span class="text-rose-500">*</span>
                    </label>
                    <select id="vehicle_id" 
                            name="vehicle_id" 
                            x-model="selectedVehicleId"
                            @change="calculate()"
                            class="w-full px-4 py-3 rounded-xl border @error('vehicle_id') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 bg-white" 
                            required>
                        <option value="">-- Silakan Pilih Mobil --</option>
                        <template x-for="item in vehicles" :key="item.id">
                            <option :value="item.id" x-text="`${item.name} - Rp ${formatRupiah(item.daily_rate)}/hari`"></option>
                        </template>
                    </select>
                    @error('vehicle_id')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal Mulai -->
                <div>
                    <label for="start_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Tanggal Mulai Sewa <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" 
                           id="start_date" 
                           name="start_date" 
                           x-model="startDate"
                           @change="calculate()"
                           min="{{ date('Y-m-d') }}"
                           class="w-full px-4 py-3 rounded-xl border @error('start_date') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                           required>
                    @error('start_date')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Tanggal Selesai -->
                <div>
                    <label for="end_date" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Tanggal Pengembalian <span class="text-rose-500">*</span>
                    </label>
                    <input type="date" 
                           id="end_date" 
                           name="end_date" 
                           x-model="endDate"
                           @change="calculate()"
                           :min="startDate"
                           class="w-full px-4 py-3 rounded-xl border @error('end_date') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                           required>
                    @error('end_date')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Opsi Sopir -->
                <div class="sm:col-span-2">
                    <label for="driver_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Layanan Sopir (Hanya untuk Mobil)
                    </label>

                    <template x-if="isMotorcycle">
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-600 flex items-center gap-2">
                            <span>🛵</span>
                            <span>Unit motor hanya tersedia untuk sewa lepas kunci tanpa sopir.</span>
                        </div>
                    </template>

                    <div x-show="!isMotorcycle">
                        <select id="driver_id" 
                                name="driver_id" 
                                x-model="selectedDriverId"
                                @change="calculate()"
                                class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 bg-white">
                            <option value="">Tanpa Sopir (Lepas Kunci)</option>
                            <template x-for="driver in availableDrivers" :key="driver.id">
                                <option :value="driver.id" x-text="`${driver.name} (+ Rp ${formatRupiah(driver.daily_fee)}/hari)`"></option>
                            </template>
                        </select>
                        <p class="text-xs text-slate-500 mt-1.5">
                            <span x-show="!selectedDriverId">Lepas kunci: Wajib mengisi nomor SIM A yang masih berlaku di bawah.</span>
                            <span x-show="selectedDriverId" class="text-emerald-700 font-medium">Dengan sopir: Pengemudi mitra siap mendampingi perjalanan Anda.</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian 2: Data Pelanggan -->
        <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
            <h2 class="text-base font-bold text-slate-900 mb-6 flex items-center gap-2 border-b border-slate-100 pb-3">
                <span class="w-6 h-6 rounded-full bg-amber-500 text-slate-950 text-xs flex items-center justify-center font-bold">2</span>
                Informasi Penyewa / Pelanggan
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Nama Lengkap -->
                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Nama Lengkap (Sesuai KTP) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           value="{{ old('name') }}"
                           placeholder="Contoh: Budi Santoso"
                           class="w-full px-4 py-3 rounded-xl border @error('name') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                           required>
                    @error('name')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- No WhatsApp / HP -->
                <div>
                    <label for="phone" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Nomor WhatsApp / HP Aktif <span class="text-rose-500">*</span>
                    </label>
                    <input type="tel" 
                           id="phone" 
                           name="phone" 
                           value="{{ old('phone') }}"
                           placeholder="Contoh: 081234567890"
                           class="w-full px-4 py-3 rounded-xl border @error('phone') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                           required>
                    @error('phone')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- NIK (16 digit) -->
                <div>
                    <label for="nik" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Nomor Induk Kependudukan (NIK KTP 16 Digit) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" 
                           id="nik" 
                           name="nik" 
                           value="{{ old('nik') }}"
                           maxlength="16"
                           minlength="16"
                           placeholder="16 Digit NIK KTP"
                           class="w-full px-4 py-3 rounded-xl border @error('nik') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 font-mono" 
                           required>
                    @error('nik')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email (Opsional) -->
                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Alamat Email (Opsional)
                    </label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           value="{{ old('email') }}"
                           placeholder="nama@email.com"
                           class="w-full px-4 py-3 rounded-xl border @error('email') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500">
                    @error('email')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Nomor SIM (Wajib bila sewa mobil tanpa sopir) -->
                <div class="sm:col-span-2" x-show="!selectedDriverId && !isMotorcycle">
                    <label for="driver_license_no" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Nomor SIM A Aktif <span class="text-rose-500">* (Wajib untuk Mobil Lepas Kunci)</span>
                    </label>
                    <input type="text" 
                           id="driver_license_no" 
                           name="driver_license_no" 
                           value="{{ old('driver_license_no') }}"
                           placeholder="Masukkan Nomor SIM A Anda"
                           class="w-full px-4 py-3 rounded-xl border @error('driver_license_no') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500 font-mono" 
                           :required="!selectedDriverId && !isMotorcycle">
                    @error('driver_license_no')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Alamat Domisili -->
                <div class="sm:col-span-2">
                    <label for="address" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Alamat Lengkap KTP / Domisili <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="address" 
                              name="address" 
                              rows="2" 
                              placeholder="Alamat jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota"
                              class="w-full px-4 py-3 rounded-xl border @error('address') border-rose-500 @else border-slate-300 @enderror text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500" 
                              required>{{ old('address') }}</textarea>
                    @error('address')
                        <p class="text-xs text-rose-600 mt-1.5">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Catatan Tambahan -->
                <div class="sm:col-span-2">
                    <label for="notes" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                        Catatan Khusus (Opsional)
                    </label>
                    <textarea id="notes" 
                              name="notes" 
                              rows="2" 
                              placeholder="Misal: waktu jemput khusus, tujuan perjalanan luar kota, dsb."
                              class="w-full px-4 py-3 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-amber-500 focus:border-amber-500">{{ old('notes') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Ringkasan Perhitungan Estimasi Biaya (Live Alpine.js) -->
        <div class="bg-gradient-to-br from-slate-900 to-slate-950 text-white rounded-3xl p-6 sm:p-8 shadow-xl border border-slate-800">
            <h3 class="text-base font-bold text-amber-400 mb-4 uppercase tracking-wider text-xs">
                Estimasi Rincian Biaya Sewa
            </h3>

            <div class="space-y-3 text-sm border-b border-slate-800 pb-5">
                <div class="flex justify-between">
                    <span class="text-slate-400">Durasi Sewa:</span>
                    <span class="font-bold text-slate-200" x-text="`${rentalDays} Hari (${formatDate(startDate)} - ${formatDate(endDate)})`"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400">Tarif Sewa Mobil:</span>
                    <span class="text-slate-200" x-text="`Rp ${formatRupiah(currentVehicleRate)} x ${rentalDays} Hari = Rp ${formatRupiah(currentVehicleRate * rentalDays)}`"></span>
                </div>
                <div class="flex justify-between" x-show="selectedDriverId">
                    <span class="text-slate-400">Tarif Jasa Sopir:</span>
                    <span class="text-slate-200" x-text="`Rp ${formatRupiah(currentDriverFee)} x ${rentalDays} Hari = Rp ${formatRupiah(currentDriverFee * rentalDays)}`"></span>
                </div>
            </div>

            <div class="pt-5 flex items-baseline justify-between">
                <div>
                    <span class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Total Biaya Reservasi:</span>
                    <p class="text-xs text-slate-500 mt-0.5">Dihitung otomatis via rumus PostgreSQL resmi</p>
                </div>
                <div class="text-right">
                    <span class="text-2xl sm:text-3xl font-black text-amber-400" x-text="`Rp ${formatRupiah(grandTotal)}`"></span>
                </div>
            </div>
        </div>

        <!-- Submit Button -->
        <div>
            <button type="submit" 
                    :disabled="!selectedVehicleId || rentalDays < 1"
                    class="w-full flex items-center justify-center gap-2 py-4 px-6 rounded-2xl font-black text-base bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-400 hover:to-amber-500 text-slate-950 shadow-xl shadow-amber-500/25 transition-all active:scale-98 disabled:opacity-50 disabled:cursor-not-allowed">
                <span>Konfirmasi Pemesanan & Lanjut Pembayaran</span>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
            <p class="text-center text-xs text-slate-500 mt-3">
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
