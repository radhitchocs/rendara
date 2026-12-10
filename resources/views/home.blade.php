@extends('layouts.app')

@section('title', 'SIPinjam FIK — Cek Ruang Kosong & Pinjam Ruang Gedung Giri Santika II')

@section('content')
    {{-- Hero singkat: langsung arahkan ke denah --}}
    <section class="border-b bg-gradient-to-b from-gray-50 to-white">
        <div class="container mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-[1.4fr_1fr] md:items-end md:py-14">
            <div>
                <p class="mb-3 inline-flex items-center gap-2 rounded-full bg-brand/10 px-3 py-1 text-xs font-semibold text-brand">
                    <x-lucide name="building" class="h-3.5 w-3.5" /> {{ $building->name }} · {{ $building->short_name }}
                </p>
                <h1 class="text-3xl font-bold leading-tight text-ink sm:text-4xl lg:text-5xl">
                    Lihat ruang kosong, ajukan pinjam, <span class="text-brand">tanpa bentrok jadwal.</span>
                </h1>
                <p class="mt-4 max-w-xl text-base text-gray-600">
                    Denah interaktif menampilkan kondisi setiap ruang — sedang kuliah, dipinjam, atau kosong — pada jam yang Anda pilih.
                    Jadwal kuliah, peminjaman, dan perawatan dikunci langsung oleh database, jadi pengajuan yang bentrok otomatis ditolak.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="#denah" class="rd-btn-primary"><x-lucide name="layers" /> Buka denah</a>
                    @if (Route::has('bookings.create'))
                        <a href="{{ route('bookings.create') }}" class="rd-btn-outline"><x-lucide name="clipboard-list" /> Ajukan peminjaman</a>
                    @endif
                </div>
            </div>
            <dl class="grid grid-cols-2 gap-3">
                @foreach ([
                    ['Ruang bisa dipinjam', $stats['rooms']],
                    ['Alat tersedia', $stats['assets']],
                    ['Peminjaman hari ini', $stats['today']],
                    ['Jadwal kuliah/minggu', $stats['courses']],
                ] as [$label, $value])
                    <div class="rounded-2xl border bg-white p-4">
                        <dt class="text-xs font-medium text-gray-500">{{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-bold text-ink">{{ number_format($value, 0, ',', '.') }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- Denah (bagian utama) --}}
    <section id="denah" class="scroll-mt-20">
        <div class="container mx-auto max-w-6xl px-4 py-8 sm:px-6">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold text-ink">Denah {{ $building->name }}</h2>
                    <p class="text-sm text-gray-600">Pilih lantai dan jam, lalu klik ruang untuk melihat jadwal dan mengajukan peminjaman.</p>
                </div>
            </div>
            <x-denah.viewer :config="$denah" />
        </div>
    </section>

    {{-- Cara pinjam --}}
    <section id="cara-pinjam" class="scroll-mt-20 border-t bg-gray-50">
        <div class="container mx-auto max-w-6xl px-4 py-12 sm:px-6">
            <h2 class="text-2xl font-bold text-ink">Cara meminjam</h2>
            <ol class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['layers', 'Cek denah', 'Pilih tanggal & jam. Ruang hijau berarti kosong; klik untuk melihat jadwalnya hari itu.'],
                    ['clipboard-list', 'Ajukan', 'Masuk dengan akun kampus, isi tujuan & jumlah peserta. Bisa sekalian pinjam proyektor atau kabel.'],
                    ['check', 'Tunggu persetujuan', 'Pengelola unit menyetujui (R. Seminar & alat bernilai tinggi: lanjut ke Wakil Dekan II).'],
                    ['door-open', 'Ambil & kembalikan', 'Serah-terima dicatat. Terlambat atau rusak menambah poin sanksi; 10 poin = diblokir sementara.'],
                ] as $index => [$icon, $title, $text])
                    <li class="rounded-2xl border bg-white p-5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand/10 text-brand"><x-lucide :name="$icon" class="h-4 w-4" /></span>
                        <p class="mt-3 text-sm font-semibold text-ink">{{ $index + 1 }}. {{ $title }}</p>
                        <p class="mt-1 text-sm text-gray-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endsection
