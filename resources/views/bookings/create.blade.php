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
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6" x-data="bookingForm(@js($config))">
    <a href="{{ route('home') }}#denah" class="inline-flex items-center gap-1.5 text-sm text-gray-600 hover:text-ink"><x-lucide name="arrow-left" class="h-4 w-4" /> Kembali ke denah</a>
    <h1 class="mt-3 text-2xl font-bold text-ink sm:text-3xl">Ajukan peminjaman</h1>
    <p class="mt-1 text-sm text-gray-600">Satu pengajuan untuk satu unit pengelola. Ketersediaan dicek langsung; keputusan akhir tetap oleh database saat dikirim.</p>

    @if ($user->isBlocked())
        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            Akun Anda diblokir sampai <strong>{{ $user->blocked_until->timezone('Asia/Jakarta')->translatedFormat('j F Y H.i') }}</strong> karena poin sanksi.
            Pengajuan baru akan ditolak sampai masa blokir selesai.
        </div>
    @endif

    @error('booking')
        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-semibold">Pengajuan ditolak</p>
            <p>{{ $message }}</p>
        </div>
    @enderror

    <form method="POST" action="{{ route('bookings.store') }}" enctype="multipart/form-data" class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]" x-ref="form">
        @csrf
        <div class="space-y-6">
            {{-- Waktu --}}
            <fieldset class="rd-card p-5 sm:p-6">
                <legend class="sr-only">Waktu</legend>
                <h2 class="text-base font-semibold text-ink">1. Waktu</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="date" class="rd-label">Tanggal</label>
                        <input id="date" name="date" type="date" x-model="date" min="{{ now('Asia/Jakarta')->toDateString() }}" required class="rd-input">
                        @error('date') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="start" class="rd-label">Mulai</label>
                        <select id="start" name="start" x-model="start" class="rd-input" required>
                            @foreach ($slots->slice(0, -1) as $slot)<option value="{{ $slot }}">{{ str_replace(':', '.', $slot) }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label for="end" class="rd-label">Selesai</label>
                        <select id="end" name="end" x-model="end" class="rd-input" required>
                            @foreach ($slots->slice(1) as $slot)<option value="{{ $slot }}">{{ str_replace(':', '.', $slot) }}</option>@endforeach
                        </select>
                        @error('end') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="mt-2 text-xs text-gray-500">Jam operasional 07.00–21.00, kelipatan 30 menit, dalam satu hari.</p>
            </fieldset>

            {{-- Ruang & alat --}}
            <fieldset class="rd-card p-5 sm:p-6">
                <legend class="sr-only">Ruang dan alat</legend>
                <h2 class="text-base font-semibold text-ink">2. Ruang &amp; alat</h2>
                <div class="mt-4">
                    <label class="rd-label" for="room-select">Ruang (opsional bila hanya meminjam alat)</label>
                    <x-ui.select id="room-select" name="room" :items="$roomItems" model="room" searchable clearable
                                 placeholder="Pilih ruang…" search-placeholder="Cari ruang, lab, lantai…" title="Pilih ruang" />
                    @error('room') <p class="rd-error">{{ $message }}</p> @enderror
                </div>

                <p class="mt-4 text-xs text-gray-500" x-show="unitName" x-cloak>
                    Pengelola: <strong x-text="unitName"></strong> — alat yang ditampilkan hanya milik unit ini.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="rd-label">Alat ber-nomor seri</p>
                        <div class="space-y-2">
                            <template x-for="asset in visibleAssets" :key="asset.id">
                                <label class="flex items-center justify-between gap-3 rounded-xl border px-3 py-2 text-sm">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="assets[]" :value="asset.id" x-model.number="selectedAssets" class="rounded border-gray-300 text-brand focus:ring-brand">
                                        <span x-text="asset.name"></span>
                                    </span>
                                    <span class="text-xs text-amber-700" x-show="asset.approval_levels === 2">2 tingkat</span>
                                </label>
                            </template>
                            <p x-show="!visibleAssets.length" class="text-sm text-gray-500">Tidak ada alat untuk unit ini.</p>
                        </div>
                    </div>
                    <div>
                        <p class="rd-label">Alat berjumlah</p>
                        <div class="space-y-2">
                            <template x-for="stock in visibleStocks" :key="stock.id">
                                <label class="flex items-center justify-between gap-3 rounded-xl border px-3 py-2 text-sm">
                                    <span>
                                        <span x-text="stock.name"></span>
                                        <span class="block text-xs" :class="stockResult(stock.id) && !stockResult(stock.id).ok ? 'text-red-600' : 'text-gray-500'"
                                              x-text="stockResult(stock.id) ? `Sisa ${stockResult(stock.id).remaining} ${stock.unit_label} di jam ini` : `Stok ${stock.quantity} ${stock.unit_label}`"></span>
                                    </span>
                                    <input type="number" min="0" :max="stock.quantity" :name="`stocks[${stock.id}]`" x-model.number="quantities[stock.id]"
                                           class="w-20 rounded-lg border border-input px-2 py-1.5 text-right text-sm" aria-label="Jumlah">
                                </label>
                            </template>
                        </div>
                    </div>
                </div>
            </fieldset>

            {{-- Kegiatan --}}
            <fieldset class="rd-card p-5 sm:p-6">
                <legend class="sr-only">Kegiatan</legend>
                <h2 class="text-base font-semibold text-ink">3. Kegiatan</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_10rem]">
                    <div>
                        <label for="purpose" class="rd-label">Tujuan kegiatan</label>
                        <input id="purpose" name="purpose" value="{{ old('purpose') }}" required maxlength="255" placeholder="Contoh: Rapat koordinasi panitia" class="rd-input">
                        @error('purpose') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="participants" class="rd-label">Jumlah peserta</label>
                        <input id="participants" name="participants" type="number" min="1" x-model="participants" required inputmode="numeric" class="rd-input">
                        <p class="rd-error" x-show="overCapacity" x-cloak x-text="`Melebihi kapasitas ruang (${roomData?.capacity} orang).`"></p>
                        @error('participants') <p class="rd-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="mt-4">
                    <label for="description" class="rd-label">Keterangan (opsional)</label>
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
                            <label for="letter" class="rd-label">Surat permohonan (PDF/JPG/PNG, maks 2 MB)</label>
                            <input id="letter" name="letter" type="file" accept=".pdf,.jpg,.jpeg,.png" required class="rd-input file:mr-3 file:rounded-full file:border-0 file:bg-gray-100 file:px-3 file:py-1">
                            @error('letter') <p class="rd-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @endif
            </fieldset>
        </div>

        {{-- Ringkasan & cek ketersediaan --}}
        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start" aria-live="polite">
            <div class="rd-card p-5">
                <h2 class="text-base font-semibold text-ink">Ketersediaan</h2>
                <p x-show="checking" class="mt-3 text-sm text-gray-500">Memeriksa…</p>
                <template x-if="!checking && !result">
                    <p class="mt-3 text-sm text-gray-500">Pilih waktu dan ruang/alat untuk mengecek.</p>
                </template>
                <template x-if="!checking && result && result.ok">
                    <p class="mt-3 flex items-center gap-2 rounded-xl bg-green-50 p-3 text-sm font-medium text-green-800"><x-lucide name="circle-check" class="h-4 w-4" /> Tersedia pada jam ini.</p>
                </template>
                <template x-if="!checking && result && !result.ok">
                    <div class="mt-3 space-y-3 text-sm">
                        <div class="rounded-xl bg-red-50 p-3 text-red-800">
                            <p class="font-semibold">Bentrok / tidak cukup</p>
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
                            <p class="font-medium text-ink">Jam kosong terdekat</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <template x-for="slot in result.alternatives.times" :key="slot.starts">
                                    <button type="button" class="rounded-full border px-3 py-1 text-xs hover:border-brand hover:text-brand" x-on:click="useTime(slot)" x-text="`${slot.starts}–${slot.ends}`"></button>
                                </template>
                            </div>
                        </div>
                        <div x-show="result.alternatives.rooms.length">
                            <p class="font-medium text-ink">Ruang serupa yang kosong</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <template x-for="alt in result.alternatives.rooms" :key="alt.code">
                                    <button type="button" class="rounded-full border px-3 py-1 text-xs hover:border-brand hover:text-brand" x-on:click="useRoom(alt.code)" x-text="`${alt.name} (${alt.capacity})`"></button>
                                </template>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">Atau tetap kirim sebagai <strong>daftar tunggu</strong>: pengajuan naik otomatis bila slot dilepas.</p>
                    </div>
                </template>
                <p class="mt-3 text-xs text-gray-500" x-show="needsTwoLevels" x-cloak>Pengajuan ini butuh 2 tingkat persetujuan (pengelola → Wakil Dekan II).</p>
            </div>

            <div class="space-y-2">
                <button type="submit" class="rd-btn-primary w-full" x-bind:disabled="result && !result.ok" @disabled($user->isBlocked())>
                    <x-lucide name="clipboard-list" /> Kirim pengajuan
                </button>
                <button type="submit" name="waitlist" value="1" class="rd-btn-outline w-full" x-show="(result && !result.ok) || {{ session('can_waitlist') ? 'true' : 'false' }}" x-cloak @disabled($user->isBlocked())>
                    Masuk daftar tunggu
                </button>
            </div>
        </aside>
    </form>
</div>
@endsection
