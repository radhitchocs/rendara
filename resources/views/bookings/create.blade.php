@extends('layouts.app')

@section('title', 'Ajukan Peminjaman — SIPinjam FIK')

@php
    $slots = collect(range(7 * 60, 21 * 60, 30))->map(fn ($m) => sprintf('%02d:%02d', intdiv($m, 60), $m % 60));
    $roomItems = $rooms->map(fn ($room) => [
        'value' => $room->code,
        'label' => $room->name,
        'group' => $room->floor->name,
        'description' => "Kapasitas {$room->capacity} · {$room->unit?->name}",
        'badge' => $room->approval_levels === 2 ? ['text' => '2 tingkat', 'class' => 'bg-amber-100 text-amber-800'] : null,
    ])->values()->all();
    $config = [
        'rooms' => $rooms->map(fn ($r) => ['code' => $r->code, 'name' => $r->name, 'capacity' => $r->capacity, 'unit_id' => $r->unit_id, 'approval_levels' => $r->approval_levels])->values(),
        'assets' => $assets->map(fn ($a) => ['id' => $a->id, 'unit_id' => $a->unit_id, 'name' => $a->name, 'category' => $a->category, 'approval_levels' => $a->approval_levels])->values(),
        'stocks' => $stocks->map(fn ($s) => ['id' => $s->id, 'unit_id' => $s->unit_id, 'name' => $s->name, 'quantity' => $s->quantity, 'unit_label' => $s->unit_label])->values(),
        'units' => $units,
        'availabilityUrl' => route('api.availability'),
        'prefill' => [
            'room' => old('room', $prefill['room']),
            'date' => old('date', $prefill['date']),
            'start' => old('start', $prefill['start']),
            'end' => old('end', $prefill['end']),
            'participants' => old('participants'),
            'assets' => array_map('intval', (array) old('assets', [])),
            'stocks' => (object) array_filter((array) old('stocks', [])),
        ],
    ];
@endphp

@section('content')
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6" x-data="bookingForm(@js($config))">
    <a href="{{ route('home') }}" class="text-[15px] font-semibold text-gray-700 underline underline-offset-4 hover:text-ink">&larr; Kembali ke denah</a>
    <h1 class="mt-3 text-[30px] font-extrabold leading-tight text-ink">Ajukan peminjaman</h1>
    <p class="mt-1 text-[15px] font-semibold text-brand">Booking request</p>

    @if ($user->isBlocked())
        <div class="mt-6 border-l-4 border-red-700 bg-red-50 px-4 py-3 text-[15px] text-red-900" role="alert">
            Akun Anda diblokir sampai <strong>{{ $user->blocked_until->timezone('Asia/Jakarta')->translatedFormat('j F Y H.i') }}</strong> karena poin sanksi.
            Pengajuan baru akan ditolak sampai masa blokir selesai.
        </div>
    @endif

    @error('booking')
        <div class="mt-6 border-l-4 border-red-700 bg-red-50 px-4 py-3 text-[15px] text-red-900" role="alert">
            <p class="font-bold">Pengajuan ditolak</p>
            <p>{{ $message }}</p>
        </div>
    @enderror

    <form method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data" class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem]" x-ref="form">
        @csrf
        <div class="divide-y divide-gray-300 border-t-[3px] border-ink">
            {{-- Waktu --}}
            <fieldset class="py-6">
                <legend class="sr-only">Waktu</legend>
                <h2 class="text-lg font-extrabold text-ink">1. Waktu</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="date" class="rd-label">Tanggal</label>
                        <input id="date" name="date" type="date" x-model="date" min="{{ now('Asia/Jakarta')->toDateString() }}" required class="rd-input">
                        <p class="mt-1 text-sm font-semibold text-ink" x-show="date" x-text="new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' })"></p>
                        @error('date') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="start" class="rd-label">Mulai</label>
                        <select id="start" name="start" x-model="start" class="rd-input tabular-nums" required>
                            @foreach ($slots->slice(0, -1) as $slot)<option value="{{ $slot }}">{{ str_replace(':', '.', $slot) }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="end" class="rd-label">Selesai</label>
                        <select id="end" name="end" x-model="end" class="rd-input tabular-nums" required>
                            @foreach ($slots->slice(1) as $slot)<option value="{{ $slot }}">{{ str_replace(':', '.', $slot) }}</option>@endforeach
                        </select>
                        @error('end') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="mt-2 text-sm text-gray-700">07.00–21.00 WIB, kelipatan 30 menit, dalam satu hari.</p>
            </fieldset>

            {{-- Ruang & alat --}}
            <fieldset class="py-6">
                <legend class="sr-only">Ruang dan alat</legend>
                <h2 class="text-lg font-extrabold text-ink">2. Ruang &amp; alat</h2>
                <div class="mt-4">
                    <label class="rd-label" for="room-select">Ruang <span class="font-normal text-gray-700">(kosongkan bila hanya meminjam alat)</span></label>
                    <x-ui.select id="room-select" name="room" :items="$roomItems" model="room" searchable clearable
                                 placeholder="Pilih ruang…" search-placeholder="Cari ruang, lab, lantai…" title="Pilih ruang" />
                    @error('room') <p class="rd-error">{{ $message }}</p> @enderror
                </div>

                <div class="mt-6 grid gap-6 sm:grid-cols-2">
                    <div>
                        <p class="rd-label">Alat ber-nomor seri</p>
                        <div class="divide-y divide-gray-200 border-y border-gray-300">
                            <template x-for="asset in visibleAssets" :key="asset.id">
                                <label class="flex min-h-11 items-center justify-between gap-3 py-2 text-[15px]">
                                    <span class="flex items-center gap-2.5">
                                        <input type="checkbox" name="assets[]" :value="asset.id" x-model.number="selectedAssets" class="h-4 w-4 rounded-sm border-gray-400 text-brand focus:ring-brand">
                                        <span x-text="asset.name"></span>
                                    </span>
                                    <span class="text-sm font-semibold text-amber-800" x-show="asset.approval_levels === 2">2 tingkat</span>
                                </label>
                            </template>
                        </div>
                        <p x-show="!visibleAssets.length" class="py-2 text-[15px] text-gray-700">Tidak ada alat untuk unit ini.</p>
                    </div>
                    <div>
                        <p class="rd-label">Alat berjumlah</p>
                        <div class="divide-y divide-gray-200 border-y border-gray-300">
                            <template x-for="stock in visibleStocks" :key="stock.id">
                                <label class="flex min-h-11 items-center justify-between gap-3 py-2 text-[15px]">
                                    <span>
                                        <span x-text="stock.name"></span>
                                        <span class="block text-sm" :class="stockResult(stock.id) && !stockResult(stock.id).ok ? 'font-semibold text-red-700' : 'text-gray-700'"
                                              x-text="stockResult(stock.id) ? `Sisa ${stockResult(stock.id).remaining} ${stock.unit_label} di jam ini` : `Stok ${stock.quantity} ${stock.unit_label}`"></span>
                                    </span>
                                    <input type="number" min="0" :max="stock.quantity" :name="`stocks[${stock.id}]`" x-model.number="quantities[stock.id]"
                                           class="w-20 rounded-md border border-gray-400 px-2 py-1.5 text-right text-[15px] tabular-nums" aria-label="Jumlah">
                                </label>
                            </template>
                        </div>
                    </div>
                </div>
            </fieldset>

            {{-- Kegiatan --}}
            <fieldset class="py-6">
                <legend class="sr-only">Kegiatan</legend>
                <h2 class="text-lg font-extrabold text-ink">3. Kegiatan</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_11rem]">
                    <div>
                        <label for="purpose" class="rd-label">Tujuan kegiatan</label>
                        <input id="purpose" name="purpose" value="{{ old('purpose') }}" required maxlength="255" placeholder="Contoh: Rapat koordinasi panitia" class="rd-input">
                        @error('purpose') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="participants" class="rd-label">Jumlah peserta</label>
                        <input id="participants" name="participants" type="number" min="1" x-model="participants" required inputmode="numeric" class="rd-input tabular-nums">
                        <p class="rd-error" x-show="overCapacity" x-cloak x-text="`Melebihi kapasitas ruang (${roomData?.capacity} orang).`"></p>
                        @error('participants') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-4">
                    <label for="description" class="rd-label">Keterangan <span class="font-normal text-gray-700">(opsional)</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="1000" class="rd-input">{{ old('description') }}</textarea>
                </div>
                @if ($user->role === \App\Enums\Role::Ormawa)
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="organization" class="rd-label">Nama ormawa / himpunan</label>
                            <input id="organization" name="organization" value="{{ old('organization', $user->name) }}" required class="rd-input">
                            @error('organization') <p class="rd-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="letter" class="rd-label">Surat permohonan <span class="font-normal text-gray-700">(PDF/JPG/PNG, maks 2 MB)</span></label>
                            <input id="letter" name="letter" type="file" accept=".pdf,.jpg,.jpeg,.png" required class="rd-input file:mr-3 file:rounded file:border-0 file:bg-gray-200 file:px-3 file:py-1 file:font-semibold">
                            @error('letter') <p class="rd-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            </fieldset>
        </div>

        {{-- Ringkasan + cek ketersediaan --}}
        <aside class="lg:sticky lg:top-6 lg:self-start" aria-live="polite">
            <div class="rounded-lg border-2 border-ink">
                <div class="border-b border-gray-300 p-5">
                    <p class="text-sm font-bold uppercase tracking-wider text-gray-700">Ringkasan</p>
                    <p class="mt-2 text-xl font-extrabold text-ink" x-text="roomData ? roomData.name : 'Belum memilih ruang'"></p>
                    <p class="mt-1 text-[15px] text-gray-900" x-text="date ? new Date(`${date}T00:00:00`).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : ''"></p>
                    <p class="text-[22px] font-extrabold tabular-nums text-ink" x-text="`${(start || '').replace(':', '.')}–${(end || '').replace(':', '.')}`"></p>
                    <dl class="mt-3 grid grid-cols-[6.5rem_1fr] gap-x-3 gap-y-1 text-[15px]">
                        <dt class="font-semibold text-gray-700" x-show="unitName">Pengelola</dt><dd x-show="unitName" x-text="unitName"></dd>
                        <dt class="font-semibold text-gray-700" x-show="roomData">Kapasitas</dt><dd x-show="roomData" x-text="`${roomData?.capacity} orang`"></dd>
                        <dt class="font-semibold text-gray-700">Persetujuan</dt><dd x-text="needsTwoLevels ? 'Pengelola, lalu Wakil Dekan II' : 'Pengelola'"></dd>
                    </dl>
                </div>

                <div class="p-5">
                    <p class="text-sm font-bold uppercase tracking-wider text-gray-700">Ketersediaan</p>
                    <p x-show="checking" class="mt-2 text-[15px] text-gray-700">Memeriksa…</p>
                    <template x-if="!checking && !result">
                        <p class="mt-2 text-[15px] text-gray-700">Pilih waktu dan ruang/alat.</p>
                    </template>
                    <template x-if="!checking && result && result.ok">
                        <p class="mt-2 flex items-center gap-2 border-l-4 border-green-700 bg-green-50 px-3 py-2 text-[15px] font-bold text-green-900">Tersedia pada jam ini</p>
                    </template>
                    <template x-if="!checking && result && !result.ok">
                        <div class="mt-2 space-y-4 text-[15px]">
                            <div class="border-l-4 border-red-700 bg-red-50 px-3 py-2 text-red-900">
                                <p class="font-bold">Bentrok / stok tidak cukup</p>
                                <ul class="mt-1 space-y-1">
                                    <template x-for="c in result.conflicts" :key="c.resource + c.starts">
                                        <li x-text="`${c.resource}: ${c.source_type} “${c.label}” ${c.starts}–${c.ends}`"></li>
                                    </template>
                                    <template x-for="s in result.stocks.filter((s) => !s.ok)" :key="s.id">
                                        <li x-text="`${stocks.find((x) => x.id === s.id)?.name}: sisa ${s.remaining}, diminta ${s.requested}`"></li>
                                    </template>
                                </ul>
                            </div>
                            <div x-show="result.alternatives.times.length">
                                <p class="font-bold text-ink">Jam kosong terdekat</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <template x-for="slot in result.alternatives.times" :key="slot.starts">
                                        <button type="button" class="rounded-md border border-gray-400 px-3 py-1.5 text-sm font-semibold tabular-nums hover:border-brand hover:text-brand" x-on:click="useTime(slot)" x-text="`${slot.starts}–${slot.ends}`"></button>
                                    </template>
                                </div>
                            </div>
                            <div x-show="result.alternatives.rooms.length">
                                <p class="font-bold text-ink">Ruang serupa yang kosong</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <template x-for="alt in result.alternatives.rooms" :key="alt.code">
                                        <button type="button" class="rounded-md border border-gray-400 px-3 py-1.5 text-sm font-semibold hover:border-brand hover:text-brand" x-on:click="useRoom(alt.code)" x-text="`${alt.name} (${alt.capacity})`"></button>
                                    </template>
                                </div>
                            </div>
                            <p class="text-sm text-gray-800">Atau kirim sebagai <strong>daftar tunggu</strong>: naik otomatis bila slot dilepas.</p>
                        </div>
                    </template>
                </div>

                <div class="space-y-2 border-t border-gray-300 p-5">
                    <button type="submit" class="rd-btn-primary w-full py-3 text-[17px]" x-bind:disabled="result && !result.ok" @disabled($user->isBlocked())>Kirim pengajuan</button>
                    <button type="submit" name="waitlist" value="1" class="rd-btn-outline w-full" x-show="(result && !result.ok) || {{ session('can_waitlist') ? 'true' : 'false' }}" x-cloak @disabled($user->isBlocked())>
                        Masuk daftar tunggu
                    </button>
                </div>
            </div>
        </aside>
    </form>
</div>
@endsection
