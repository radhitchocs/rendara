<?php

use App\Casts\WhatsappNumber;

return [
    /*
    |--------------------------------------------------------------------------
    | Business Configurations
    |--------------------------------------------------------------------------
    | All business rules, payment destination info, and contact details are
    | defined here and loaded from environment variables.
    */

    'bank' => [
        'name' => env('RENDARA_BANK_NAME', 'Bank Central Asia (BCA)'),
        'account_number' => env('RENDARA_BANK_ACCOUNT_NUMBER', '8830123456'),
        'account_holder' => env('RENDARA_BANK_ACCOUNT_HOLDER', 'PT Rendara Rental Indonesia'),
    ],

    'rental' => [
        'expire_hours' => (int) env('RENDARA_EXPIRE_HOURS', 24),
        'late_penalty_multiplier' => (float) env('RENDARA_LATE_PENALTY_MULTIPLIER', 1.5),
    ],

    // Token endpoint /cron/expire-pending. Tanpa nilai, endpoint selalu menolak (401).
    // Di Vercel cukup isi CRON_SECRET (dikirim Vercel Cron sebagai Authorization: Bearer).
    'cron_token' => env('RENDARA_CRON_TOKEN', env('CRON_SECRET')),

    /*
    | Peta publik (/peta & landing). Tile Thunderforest Atlas dipakai bila
    | kunci tersedia; tanpa kunci peta jatuh ke tile OpenStreetMap standar.
    */
    'map' => [
        'thunderforest_key' => env('THUNDERFOREST_API_KEY'),
        'center' => [112.7521, -7.2575],
        'zoom' => 12,
        'min_zoom' => 10,
        'max_zoom' => 18,
    ],

    'admin_whatsapp' => WhatsappNumber::normalize(env('RENDARA_ADMIN_WHATSAPP', env('RENDARA_WHATSAPP', '6281234567890'))),

    'contact' => [
        'company_name' => 'Rendara Rental Mobil',
        'tagline' => 'Sewa Kendaraan Aman, Nyaman, dan Terpercaya',
        'phone' => env('RENDARA_PHONE', '081234567890'),
        'whatsapp' => WhatsappNumber::normalize(env('RENDARA_WHATSAPP', '6281234567890')),
        'email' => env('RENDARA_EMAIL', 'halo@rendara.com'),
        'address' => env('RENDARA_ADDRESS', 'Jl. Merdeka Barat No. 88, Jakarta Pusat, DKI Jakarta 10110'),
    ],

    'demo' => [
        'admin' => [
            'name' => 'Administrator Rendara',
            'email' => env('ADMIN_EMAIL', 'admin@rendara.com'),
            'password' => env('ADMIN_PASSWORD', 'password'),
        ],
        'staff' => [
            'name' => 'Staff Operasional',
            'email' => env('STAFF_EMAIL', 'staff@rendara.com'),
            'password' => env('STAFF_PASSWORD', 'password'),
        ],
    ],
];
