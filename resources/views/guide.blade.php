@extends('layouts.app')

@section('title', 'Panduan — SIPinjam FIK')

@php
    $statuses = [
        ['tersedia', 'Kosong', 'Putih dengan bingkai hijau tebal dan titik hijau. Bisa diajukan.'],
        ['kuliah', 'Sedang kuliah', 'Biru dengan garis miring. Jadwal kuliah semester berjalan; tidak bisa dipinjam.'],
        ['dipinjam', 'Dipinjam', 'Merah. Peminjaman sudah disetujui atau sedang berlangsung.'],
        ['menunggu', 'Menunggu persetujuan', 'Kuning dengan bingkai putus-putus. Sudah diajukan orang lain; Anda masih bisa masuk daftar tunggu.'],
        ['perawatan', 'Perawatan', 'Abu gelap dengan pola silang. Ruang sedang diperbaiki.'],
        ['tidak_bisa', 'Tidak bisa dipinjam', 'Abu muda. Kantor, toilet, perpustakaan, dan ruang teknis.'],
    ];
@endphp

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <h1 class="text-[32px] font-extrabold leading-tight text-ink">Panduan meminjam</h1>
    <p class="mt-1 text-[15px] font-semibold text-brand">Borrowing guide · Gedung Giri Santika II</p>

    <ol class="mt-8 space-y-6 border-l-[3px] border-ink pl-6 text-[16px] text-gray-900">
        <li>
            <h2 class="text-xl font-extrabold text-ink">1. Cek denah</h2>
            <p class="mt-1">Di <a href="{{ route('home') }}" class="font-semibold text-brand underline underline-offset-4">beranda</a>, pilih lantai, lalu geser penanda merah di strip waktu (07.00–21.00, per 30 menit). Klik ruang untuk melihat kapasitas, fasilitas, dan jadwalnya hari itu.</p>
        </li>
        <li>
            <h2 class="text-xl font-extrabold text-ink">2. Ajukan</h2>
            <p class="mt-1">Tekan <strong>Ajukan peminjaman</strong>, masuk dengan akun kampus, isi jam, tujuan, dan jumlah peserta. Alat (proyektor, kabel HDMI, dan lainnya) bisa dipinjam sekaligus. Ormawa wajib melampirkan surat permohonan.</p>
            <p class="mt-1">Satu pengajuan hanya untuk satu pengelola (TU atau satu laboratorium). Jika jam bentrok, sistem langsung menunjukkan jam kosong terdekat dan ruang serupa.</p>
        </li>
        <li>
            <h2 class="text-xl font-extrabold text-ink">3. Tunggu persetujuan</h2>
            <p class="mt-1">Ruang kelas dan laboratorium disetujui pengelolanya. R. Seminar dan alat bernilai tinggi lanjut ke Wakil Dekan II. Pengajuan yang tidak diproses dalam 48 jam kedaluwarsa. Pantau di <strong>Pengajuan saya</strong>.</p>
        </li>
        <li>
            <h2 class="text-xl font-extrabold text-ink">4. Ambil dan kembalikan</h2>
            <p class="mt-1">Serah-terima dicatat pengelola. Terlambat lebih dari 15 menit menambah 3 poin, kerusakan 5 poin. <strong>10 poin dalam 90 hari = akun diblokir 30 hari.</strong></p>
        </li>
    </ol>

    <h2 class="mt-12 text-xl font-extrabold text-ink">Arti warna di denah</h2>
    <ul class="mt-4 divide-y divide-gray-300 border-y border-gray-300">
        @foreach ($statuses as [$status, $label, $text])
            <li class="flex items-start gap-4 py-3 text-[15px]">
                <span class="dn-swatch is-{{ $status }} mt-0.5" style="width:22px;height:22px" aria-hidden="true"></span>
                <span><strong class="text-ink">{{ $label }}</strong> — {{ $text }}</span>
            </li>
        @endforeach
    </ul>

    <h2 class="mt-12 text-xl font-extrabold text-ink">Jam operasional</h2>
    <p class="mt-2 text-[16px] text-gray-900">Pukul 07.00–21.00 WIB. Peminjaman dalam satu hari, kelipatan 30 menit. Pertanyaan: {{ config('sipinjam.contact.unit') }} (<a href="mailto:{{ config('sipinjam.contact.email') }}" class="font-semibold text-brand underline underline-offset-4">{{ config('sipinjam.contact.email') }}</a>).</p>

    <div class="mt-10 flex flex-wrap gap-3">
        <a href="{{ route('home') }}" class="rd-btn-primary">Buka denah</a>
        <a href="{{ route('bookings.create') }}" class="rd-btn-outline">Ajukan peminjaman</a>
    </div>
</div>
@endsection
