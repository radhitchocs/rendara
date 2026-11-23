<?php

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

    'cron_token' => env('RENDARA_CRON_TOKEN', 'rendara-secret-cron-token'),

    'admin_whatsapp' => env('RENDARA_ADMIN_WHATSAPP', env('RENDARA_WHATSAPP', '6281234567890')),

    'contact' => [
        'company_name' => 'Rendara Rental Mobil',
        'tagline' => 'Sewa Kendaraan Aman, Nyaman, dan Terpercaya',
        'phone' => env('RENDARA_PHONE', '081234567890'),
        'whatsapp' => env('RENDARA_WHATSAPP', '6281234567890'),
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
