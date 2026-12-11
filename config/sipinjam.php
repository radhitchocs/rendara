<?php

use App\Casts\WhatsappNumber;

return [
    /*
    |--------------------------------------------------------------------------
    | SIPinjam FIK — Sistem Peminjaman Ruang & Aset Fakultas Ilmu Komputer
    |--------------------------------------------------------------------------
    | Aturan bisnis utama (jam operasional, ambang sanksi, batas persetujuan)
    | ada di database (CHECK constraint & tabel rule_settings). Konfigurasi di
    | sini hanya untuk tampilan dan integrasi.
    */

    'institution' => [
        'name' => 'Fakultas Ilmu Komputer',
        'university' => 'UPN "Veteran" Jawa Timur',
        'short' => 'FIK UPN "Veteran" Jatim',
    ],

    // Gedung yang ditampilkan di beranda (kode tabel buildings)
    'default_building' => env('SIPINJAM_DEFAULT_BUILDING', 'GS2'),

    // Slot waktu peminjaman (menit) — selaras dengan CHECK bookings_operating_hours
    'slot_minutes' => 30,
    'opens_at' => '07:00',
    'closes_at' => '21:00',

    'contact' => [
        'unit' => 'Tata Usaha FIK',
        'email' => env('SIPINJAM_EMAIL', 'tu.fik@example.ac.id'),
        'whatsapp' => WhatsappNumber::normalize(env('SIPINJAM_WHATSAPP', '6281234567890')),
    ],

    // Tampilkan daftar akun demo di halaman masuk (matikan setelah akun asli dipakai)
    'show_demo_accounts' => (bool) env('SIPINJAM_SHOW_DEMO_ACCOUNTS', true),

    // Token endpoint /cron/*. Tanpa nilai, endpoint selalu menolak (401).
    'cron_token' => env('SIPINJAM_CRON_TOKEN', env('CRON_SECRET')),
];
