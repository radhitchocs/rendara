<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Enums\VehicleType;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Partner;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleCategory;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ====================================================================
        // 1. Mitra Rental Fiktif di Area Surabaya (9 Mitra)
        // ====================================================================
        $partnersData = [
            [
                'name' => 'Surabaya Auto Trans',
                'slug' => 'surabaya-auto-trans',
                'description' => 'Spesialis sewa mobil keluarga dan dinas terpercaya di Surabaya Timur. Unit terawat, bersih, dan wangi.',
                'address' => 'Jl. Rungkut Madya No. 42, Rungkut, Surabaya Timur 60293',
                'latitude' => -7.329200,
                'longitude' => 112.786500,
                'phone' => '031-8701234',
                'whatsapp' => '628123456701',
                'instagram' => '@sby_autotrans',
                'opening_hours' => [
                    'senin' => ['open' => '07:30', 'close' => '21:00'],
                    'selasa' => ['open' => '07:30', 'close' => '21:00'],
                    'rabu' => ['open' => '07:30', 'close' => '21:00'],
                    'kamis' => ['open' => '07:30', 'close' => '21:00'],
                    'jumat' => ['open' => '07:30', 'close' => '21:00'],
                    'sabtu' => ['open' => '08:00', 'close' => '22:00'],
                    'minggu' => ['open' => '08:00', 'close' => '18:00'],
                ],
                'bank_name' => 'Bank Central Asia (BCA)',
                'bank_account_no' => '8290182731',
                'bank_account_holder' => 'Surabaya Auto Trans',
                'is_active' => true,
            ],
            [
                'name' => 'Rungkut Motor Rent',
                'slug' => 'rungkut-motor-rent',
                'description' => 'Sewa motor matic dan bebek harian terjangkau di sekitar kampus UPN dan Rungkut Industri.',
                'address' => 'Jl. Rungkut Asri Timur No. 18, Rungkut, Surabaya Timur 60293',
                'latitude' => -7.321100,
                'longitude' => 112.779800,
                'phone' => '031-8712345',
                'whatsapp' => '628123456702',
                'instagram' => '@rungkut_motorrent',
                'opening_hours' => [
                    'senin' => ['open' => '08:00', 'close' => '20:00'],
                    'selasa' => ['open' => '08:00', 'close' => '20:00'],
                    'rabu' => ['open' => '08:00', 'close' => '20:00'],
                    'kamis' => ['open' => '08:00', 'close' => '20:00'],
                    'jumat' => ['open' => '08:00', 'close' => '20:00'],
                    'sabtu' => ['open' => '08:00', 'close' => '21:00'],
                    'minggu' => null, // Libur hari Minggu
                ],
                'bank_name' => 'Bank Mandiri',
                'bank_account_no' => '1420019283741',
                'bank_account_holder' => 'Rungkut Motor Rent',
                'is_active' => true,
            ],
            [
                'name' => 'Bintang Timur Rent Car & Bike',
                'slug' => 'bintang-timur-rent',
                'description' => 'Penyewaan mobil dan motor terlengkap di kawasan MERR Surabaya Timur. Melayani lepas kunci & sopir.',
                'address' => 'Jl. Dr. Ir. H. Soekarno (MERR) No. 88, Sukolilo, Surabaya 60117',
                'latitude' => -7.298500,
                'longitude' => 112.785400,
                'phone' => '031-5923456',
                'whatsapp' => '628123456703',
                'instagram' => '@bintangtimur_trans',
                'opening_hours' => [
                    'senin' => ['open' => '07:00', 'close' => '22:00'],
                    'selasa' => ['open' => '07:00', 'close' => '22:00'],
                    'rabu' => ['open' => '07:00', 'close' => '22:00'],
                    'kamis' => ['open' => '07:00', 'close' => '22:00'],
                    'jumat' => ['open' => '07:00', 'close' => '22:00'],
                    'sabtu' => ['open' => '07:00', 'close' => '23:00'],
                    'minggu' => ['open' => '08:00', 'close' => '20:00'],
                ],
                'bank_name' => 'Bank Rakyat Indonesia (BRI)',
                'bank_account_no' => '009101002938501',
                'bank_account_holder' => 'Bintang Timur Transport',
                'is_active' => true,
            ],
            [
                'name' => 'Gubeng Lestari Rental',
                'slug' => 'gubeng-lestari-rental',
                'description' => 'Rental mobil prima dekat Stasiun Gubeng. Siap antar-jemput stasiun, hotel, dan kantor pemerintahan.',
                'address' => 'Jl. Raya Gubeng No. 65, Gubeng, Surabaya Pusat 60281',
                'latitude' => -7.275800,
                'longitude' => 112.753300,
                'phone' => '031-5034567',
                'whatsapp' => '628123456704',
                'instagram' => '@gubenglestari_rent',
                'opening_hours' => [
                    'senin' => ['open' => '06:00', 'close' => '22:00'],
                    'selasa' => ['open' => '06:00', 'close' => '22:00'],
                    'rabu' => ['open' => '06:00', 'close' => '22:00'],
                    'kamis' => ['open' => '06:00', 'close' => '22:00'],
                    'jumat' => ['open' => '06:00', 'close' => '22:00'],
                    'sabtu' => ['open' => '06:00', 'close' => '23:00'],
                    'minggu' => ['open' => '07:00', 'close' => '21:00'],
                ],
                'bank_name' => 'Bank Central Asia (BCA)',
                'bank_account_no' => '8290991823',
                'bank_account_holder' => 'Gubeng Lestari Rental',
                'is_active' => true,
            ],
            [
                'name' => 'Cahaya Scoot Surabaya',
                'slug' => 'cahaya-scoot-surabaya',
                'description' => 'Sewa motor matic dan vespa matic bergaya di Surabaya Pusat. Helm SNI higienis & jas hujan gratis.',
                'address' => 'Jl. Dharmawangsa No. 29, Airlangga, Gubeng, Surabaya 60286',
                'latitude' => -7.272100,
                'longitude' => 112.761200,
                'phone' => '031-5045678',
                'whatsapp' => '628123456705',
                'instagram' => '@cahayascoot.sub',
                'opening_hours' => [
                    'senin' => ['open' => '08:30', 'close' => '20:30'],
                    'selasa' => ['open' => '08:30', 'close' => '20:30'],
                    'rabu' => ['open' => '08:30', 'close' => '20:30'],
                    'kamis' => ['open' => '08:30', 'close' => '20:30'],
                    'jumat' => ['open' => '08:30', 'close' => '20:30'],
                    'sabtu' => ['open' => '09:00', 'close' => '21:00'],
                    'minggu' => ['open' => '09:00', 'close' => '17:00'],
                ],
                'bank_name' => 'Bank Negara Indonesia (BNI)',
                'bank_account_no' => '0829103948',
                'bank_account_holder' => 'Cahaya Scoot Surabaya',
                'is_active' => true,
            ],
            [
                'name' => 'Arek Trans Suroboyo',
                'slug' => 'arek-trans-suroboyo',
                'description' => 'Layanan rental mobil keluarga, pickup, dan sepeda motor di area Wonokromo & Joyoboyo.',
                'address' => 'Jl. Wonokromo No. 112, Wonokromo, Surabaya Selatan 60243',
                'latitude' => -7.300500,
                'longitude' => 112.738100,
                'phone' => '031-8289012',
                'whatsapp' => '628123456706',
                'instagram' => '@arektrans_sby',
                'opening_hours' => [
                    'senin' => ['open' => '08:00', 'close' => '21:00'],
                    'selasa' => ['open' => '08:00', 'close' => '21:00'],
                    'rabu' => ['open' => '08:00', 'close' => '21:00'],
                    'kamis' => ['open' => '08:00', 'close' => '21:00'],
                    'jumat' => ['open' => '08:00', 'close' => '21:00'],
                    'sabtu' => ['open' => '08:00', 'close' => '21:00'],
                    'minggu' => ['open' => '09:00', 'close' => '18:00'],
                ],
                'bank_name' => 'Bank Central Asia (BCA)',
                'bank_account_no' => '8290334812',
                'bank_account_holder' => 'Arek Trans Suroboyo',
                'is_active' => true,
            ],
            [
                'name' => 'Jemursari Prima Rent',
                'slug' => 'jemursari-prima-rent',
                'description' => 'Rental mobil segmen eksekutif dan keluarga di Jemursari. Menyediakan Avanza, Innova Reborn, Zenix.',
                'address' => 'Jl. Raya Jemursari No. 154, Wonocolo, Surabaya 60237',
                'latitude' => -7.316800,
                'longitude' => 112.751200,
                'phone' => '031-8432109',
                'whatsapp' => '628123456707',
                'instagram' => '@jemursariprima_rent',
                'opening_hours' => [
                    'senin' => ['open' => '08:00', 'close' => '21:00'],
                    'selasa' => ['open' => '08:00', 'close' => '21:00'],
                    'rabu' => ['open' => '08:00', 'close' => '21:00'],
                    'kamis' => ['open' => '08:00', 'close' => '21:00'],
                    'jumat' => ['open' => '08:00', 'close' => '21:00'],
                    'sabtu' => ['open' => '08:00', 'close' => '22:00'],
                    'minggu' => null, // Libur Minggu
                ],
                'bank_name' => 'Bank Mandiri',
                'bank_account_no' => '1420088273615',
                'bank_account_holder' => 'Jemursari Prima Rent',
                'is_active' => true,
            ],
            [
                'name' => 'Kampus Express Bike Rental',
                'slug' => 'kampus-express-bike',
                'description' => 'Rental motor khusus mahasiswa dan pekerja area ITS, PENS, Unair C. Syarat mudah & harga hemat.',
                'address' => 'Jl. Gebang Putih No. 15, Sukolilo, Surabaya Timur 60117',
                'latitude' => -7.288500,
                'longitude' => 112.793200,
                'phone' => '031-5991234',
                'whatsapp' => '628123456708',
                'instagram' => '@kampusexpress_bike',
                'opening_hours' => [
                    'senin' => ['open' => '07:30', 'close' => '21:30'],
                    'selasa' => ['open' => '07:30', 'close' => '21:30'],
                    'rabu' => ['open' => '07:30', 'close' => '21:30'],
                    'kamis' => ['open' => '07:30', 'close' => '21:30'],
                    'jumat' => ['open' => '07:30', 'close' => '21:30'],
                    'sabtu' => ['open' => '08:00', 'close' => '21:00'],
                    'minggu' => ['open' => '09:00', 'close' => '19:00'],
                ],
                'bank_name' => 'Bank Rakyat Indonesia (BRI)',
                'bank_account_no' => '009101009827502',
                'bank_account_holder' => 'Kampus Express Bike Rental',
                'is_active' => true,
            ],
            [
                'name' => 'Surabaya Barat Transport',
                'slug' => 'surabaya-barat-transport',
                'description' => 'Pusat sewa mobil matic dan motor adventure di Surabaya Barat (Wiyung, Citraland, Graha Famili).',
                'address' => 'Jl. Raya Menganti Wiyung No. 77, Wiyung, Surabaya Barat 60228',
                'latitude' => -7.308200,
                'longitude' => 112.695800,
                'phone' => '031-7521098',
                'whatsapp' => '628123456709',
                'instagram' => '@sbybarat_transport',
                'opening_hours' => [
                    'senin' => ['open' => '08:00', 'close' => '21:00'],
                    'selasa' => ['open' => '08:00', 'close' => '21:00'],
                    'rabu' => ['open' => '08:00', 'close' => '21:00'],
                    'kamis' => ['open' => '08:00', 'close' => '21:00'],
                    'jumat' => ['open' => '08:00', 'close' => '21:00'],
                    'sabtu' => ['open' => '08:00', 'close' => '22:00'],
                    'minggu' => ['open' => '08:00', 'close' => '20:00'],
                ],
                'bank_name' => 'Bank Central Asia (BCA)',
                'bank_account_no' => '8290441928',
                'bank_account_holder' => 'Surabaya Barat Transport',
                'is_active' => true,
            ],
        ];

        $partners = [];
        foreach ($partnersData as $data) {
            $partners[] = Partner::create($data);
        }

        // ====================================================================
        // 2. Akun Demo Users (Admin, Staff, 2 Partner Staff)
        // ====================================================================
        // Admin Rendara
        User::create([
            'name' => 'Administrator Rendara',
            'email' => 'admin@rendara.id',
            'password' => Hash::make('password'),
            'role' => Role::Admin,
            'partner_id' => null,
            'email_verified_at' => now(),
        ]);
        User::create([
            'name' => 'Administrator Rendara (Alt)',
            'email' => 'admin@rendara.com',
            'password' => Hash::make('password'),
            'role' => Role::Admin,
            'partner_id' => null,
            'email_verified_at' => now(),
        ]);

        // Staff Rendara (Global Ops)
        User::create([
            'name' => 'Staff Operasional Rendara',
            'email' => 'staff@rendara.id',
            'password' => Hash::make('password'),
            'role' => Role::Staff,
            'partner_id' => null,
            'email_verified_at' => now(),
        ]);
        User::create([
            'name' => 'Staff Operasional Rendara (Alt)',
            'email' => 'staff@rendara.com',
            'password' => Hash::make('password'),
            'role' => Role::Staff,
            'partner_id' => null,
            'email_verified_at' => now(),
        ]);

        // Partner 1 Staff (Surabaya Auto Trans)
        User::create([
            'name' => 'Staff Surabaya Auto Trans',
            'email' => 'partner1@rendara.id',
            'password' => Hash::make('password'),
            'role' => Role::Partner,
            'partner_id' => $partners[0]->id, // Surabaya Auto Trans
            'email_verified_at' => now(),
        ]);

        // Partner 2 Staff (Rungkut Motor Rent)
        User::create([
            'name' => 'Staff Rungkut Motor Rent',
            'email' => 'partner2@rendara.id',
            'password' => Hash::make('password'),
            'role' => Role::Partner,
            'partner_id' => $partners[1]->id, // Rungkut Motor Rent
            'email_verified_at' => now(),
        ]);

        // ====================================================================
        // 3. Kategori Kendaraan (Mobil & Motor)
        // ====================================================================
        $catMpv = VehicleCategory::create(['type' => VehicleType::Car, 'name' => 'MPV Keluarga', 'slug' => 'mpv-keluarga']);
        $catCity = VehicleCategory::create(['type' => VehicleType::Car, 'name' => 'City Car / Hatchback', 'slug' => 'city-car']);
        $catSuv = VehicleCategory::create(['type' => VehicleType::Car, 'name' => 'SUV Tangguh', 'slug' => 'suv-tangguh']);
        $catSedan = VehicleCategory::create(['type' => VehicleType::Car, 'name' => 'Sedan Eksekutif', 'slug' => 'sedan-eksekutif']);

        $catMatic = VehicleCategory::create(['type' => VehicleType::Motorcycle, 'name' => 'Motor Matic', 'slug' => 'motor-matic']);
        $catBebekSport = VehicleCategory::create(['type' => VehicleType::Motorcycle, 'name' => 'Bebek & Sport', 'slug' => 'bebek-sport']);
        $catTrail = VehicleCategory::create(['type' => VehicleType::Motorcycle, 'name' => 'Motor Trail & Touring', 'slug' => 'motor-trail']);

        // ====================================================================
        // 4. Sopir per Mitra (Hanya untuk mitra yang menyewakan mobil)
        // ====================================================================
        $drivers = [];
        $driverProfiles = [
            // Surabaya Auto Trans (Partner 0)
            ['partner_id' => $partners[0]->id, 'name' => 'Bambang Supriyadi', 'phone' => '0812340001', 'daily_fee' => 150000],
            ['partner_id' => $partners[0]->id, 'name' => 'Agus Kurniawan', 'phone' => '0812340002', 'daily_fee' => 175000],

            // Bintang Timur Rent (Partner 2)
            ['partner_id' => $partners[2]->id, 'name' => 'Hendra Setiawan', 'phone' => '0812340003', 'daily_fee' => 150000],

            // Gubeng Lestari Rental (Partner 3)
            ['partner_id' => $partners[3]->id, 'name' => 'Dwi Cahyono', 'phone' => '0812340004', 'daily_fee' => 200000],
            ['partner_id' => $partners[3]->id, 'name' => 'Eko Prasetyo', 'phone' => '0812340005', 'daily_fee' => 175000],

            // Arek Trans Suroboyo (Partner 5)
            ['partner_id' => $partners[5]->id, 'name' => 'Fajar Ramadhan', 'phone' => '0812340006', 'daily_fee' => 150000],

            // Jemursari Prima Rent (Partner 6)
            ['partner_id' => $partners[6]->id, 'name' => 'Guruh Soebagyo', 'phone' => '0812340007', 'daily_fee' => 175000],

            // Surabaya Barat Transport (Partner 8)
            ['partner_id' => $partners[8]->id, 'name' => 'Hariadi Wibowo', 'phone' => '0812340008', 'daily_fee' => 150000],
        ];

        foreach ($driverProfiles as $dp) {
            $drivers[] = Driver::create($dp);
        }

        // ====================================================================
        // 5. Armada Kendaraan (30 Unit Total Mobil & Motor)
        // ====================================================================
        $vehiclesData = [
            // Partner 0: Surabaya Auto Trans (Cars only)
            ['partner_id' => $partners[0]->id, 'category_id' => $catMpv->id, 'plate_number' => 'L 1029 SA', 'brand' => 'Toyota', 'model' => 'Avanza 1.3 G', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 7, 'fuel_type' => 'Bensin', 'daily_rate' => 350000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[0]->id, 'category_id' => $catMpv->id, 'plate_number' => 'L 1492 SB', 'brand' => 'Mitsubishi', 'model' => 'Xpander Ultimate', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 7, 'fuel_type' => 'Bensin', 'daily_rate' => 450000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[0]->id, 'category_id' => $catCity->id, 'plate_number' => 'L 1928 SC', 'brand' => 'Honda', 'model' => 'Brio RS', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 5, 'fuel_type' => 'Bensin', 'daily_rate' => 300000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[0]->id, 'category_id' => $catSuv->id, 'plate_number' => 'L 1184 SD', 'brand' => 'Toyota', 'model' => 'Rush GR Sport', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 7, 'fuel_type' => 'Bensin', 'daily_rate' => 450000, 'status' => VehicleStatus::Available],

            // Partner 1: Rungkut Motor Rent (Motorcycles only)
            ['partner_id' => $partners[1]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 2849 RA', 'brand' => 'Honda', 'model' => 'Vario 160 CBS', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 90000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[1]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 2930 RB', 'brand' => 'Honda', 'model' => 'BeAT eSP', 'year' => 2022, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 75000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[1]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 2110 RC', 'brand' => 'Yamaha', 'model' => 'NMAX 155 Connected', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 125000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[1]->id, 'category_id' => $catTrail->id, 'plate_number' => 'L 2999 RD', 'brand' => 'Honda', 'model' => 'CRF 150L', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 150000, 'status' => VehicleStatus::Available],

            // Partner 2: Bintang Timur Rent (Both Cars & Bikes)
            ['partner_id' => $partners[2]->id, 'category_id' => $catMpv->id, 'plate_number' => 'L 1827 BT', 'brand' => 'Toyota', 'model' => 'Innova Reborn 2.4 G', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 7, 'fuel_type' => 'Diesel', 'daily_rate' => 600000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[2]->id, 'category_id' => $catCity->id, 'plate_number' => 'L 1828 BT', 'brand' => 'Toyota', 'model' => 'Yaris GR Sport', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 5, 'fuel_type' => 'Bensin', 'daily_rate' => 450000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[2]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 2829 BT', 'brand' => 'Yamaha', 'model' => 'Aerox 155 VVA', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 110000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[2]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 2830 BT', 'brand' => 'Honda', 'model' => 'Scoopy Stylish', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 85000, 'status' => VehicleStatus::Available],

            // Partner 3: Gubeng Lestari Rental (Cars only)
            ['partner_id' => $partners[3]->id, 'category_id' => $catSedan->id, 'plate_number' => 'L 1001 GL', 'brand' => 'Toyota', 'model' => 'Camry 2.5 V', 'year' => 2022, 'transmission' => Transmission::Automatic, 'seats' => 5, 'fuel_type' => 'Bensin', 'daily_rate' => 1350000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[3]->id, 'category_id' => $catMpv->id, 'plate_number' => 'L 1002 GL', 'brand' => 'Toyota', 'model' => 'Kijang Innova Zenix 2.0 V', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 7, 'fuel_type' => 'Bensin', 'daily_rate' => 750000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[3]->id, 'category_id' => $catSuv->id, 'plate_number' => 'L 1003 GL', 'brand' => 'Toyota', 'model' => 'Fortuner 2.8 VRZ', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 7, 'fuel_type' => 'Diesel', 'daily_rate' => 1100000, 'status' => VehicleStatus::Available],

            // Partner 4: Cahaya Scoot Surabaya (Motorcycles only)
            ['partner_id' => $partners[4]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 3001 CS', 'brand' => 'Vespa', 'model' => 'Sprint S 150 i-Get', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 200000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[4]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 3002 CS', 'brand' => 'Vespa', 'model' => 'Primavera 150', 'year' => 2022, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 180000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[4]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 3003 CS', 'brand' => 'Yamaha', 'model' => 'Fazzio Lux Hybrid', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 95000, 'status' => VehicleStatus::Available],

            // Partner 5: Arek Trans Suroboyo (Both Cars & Bikes)
            ['partner_id' => $partners[5]->id, 'category_id' => $catMpv->id, 'plate_number' => 'L 1555 AT', 'brand' => 'Daihatsu', 'model' => 'Xenia 1.3 R', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 7, 'fuel_type' => 'Bensin', 'daily_rate' => 330000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[5]->id, 'category_id' => $catCity->id, 'plate_number' => 'L 1556 AT', 'brand' => 'Daihatsu', 'model' => 'Sigra 1.2 R Deluxe', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 7, 'fuel_type' => 'Bensin', 'daily_rate' => 280000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[5]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 2555 AT', 'brand' => 'Honda', 'model' => 'Vario 125 eSP', 'year' => 2022, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 80000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[5]->id, 'category_id' => $catBebekSport->id, 'plate_number' => 'L 2556 AT', 'brand' => 'Yamaha', 'model' => 'Jupiter MX King 150', 'year' => 2021, 'transmission' => Transmission::Manual, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 85000, 'status' => VehicleStatus::Available],

            // Partner 6: Jemursari Prima Rent (Cars only)
            ['partner_id' => $partners[6]->id, 'category_id' => $catMpv->id, 'plate_number' => 'L 1777 JP', 'brand' => 'Toyota', 'model' => 'Innova Venturer 2.4', 'year' => 2022, 'transmission' => Transmission::Automatic, 'seats' => 7, 'fuel_type' => 'Diesel', 'daily_rate' => 700000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[6]->id, 'category_id' => $catSuv->id, 'plate_number' => 'L 1778 JP', 'brand' => 'Mitsubishi', 'model' => 'Pajero Sport Dakar 4x2', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 7, 'fuel_type' => 'Diesel', 'daily_rate' => 1100000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[6]->id, 'category_id' => $catCity->id, 'plate_number' => 'L 1779 JP', 'brand' => 'Suzuki', 'model' => 'Baleno Hatchback', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 5, 'fuel_type' => 'Bensin', 'daily_rate' => 400000, 'status' => VehicleStatus::Available],

            // Partner 7: Kampus Express Bike Rental (Motorcycles only)
            ['partner_id' => $partners[7]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 3771 KE', 'brand' => 'Honda', 'model' => 'BeAT Street', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 75000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[7]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 3772 KE', 'brand' => 'Yamaha', 'model' => 'Mio M3 125', 'year' => 2021, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 65000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[7]->id, 'category_id' => $catBebekSport->id, 'plate_number' => 'L 3773 KE', 'brand' => 'Honda', 'model' => 'Supra X 125 FI', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 70000, 'status' => VehicleStatus::Available],

            // Partner 8: Surabaya Barat Transport (Both Cars & Bikes)
            ['partner_id' => $partners[8]->id, 'category_id' => $catSuv->id, 'plate_number' => 'L 1991 SB', 'brand' => 'Honda', 'model' => 'HR-V SE CVT', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 5, 'fuel_type' => 'Bensin', 'daily_rate' => 650000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[8]->id, 'category_id' => $catMpv->id, 'plate_number' => 'L 1992 SB', 'brand' => 'Hyundai', 'model' => 'Stargazer Prime', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 7, 'fuel_type' => 'Bensin', 'daily_rate' => 450000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[8]->id, 'category_id' => $catTrail->id, 'plate_number' => 'L 2991 SB', 'brand' => 'Kawasaki', 'model' => 'KLX 150 BF', 'year' => 2022, 'transmission' => Transmission::Manual, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 160000, 'status' => VehicleStatus::Available],
            ['partner_id' => $partners[8]->id, 'category_id' => $catMatic->id, 'plate_number' => 'L 2992 SB', 'brand' => 'Honda', 'model' => 'PCX 160 ABS', 'year' => 2023, 'transmission' => Transmission::Automatic, 'seats' => 2, 'fuel_type' => 'Bensin', 'daily_rate' => 135000, 'status' => VehicleStatus::Available],
        ];

        $vehicles = [];
        foreach ($vehiclesData as $vd) {
            $vehicles[] = Vehicle::create($vd);
        }

        // ====================================================================
        // 6. Pelanggan Contoh (Customers)
        // ====================================================================
        $customers = [
            Customer::create([
                'name' => 'Budi Santoso',
                'phone' => '081234567890',
                'email' => 'budi.santoso@gmail.com',
                'nik' => '3578011205900001',
                'driver_license_no' => 'SIM-357801-99881',
                'address' => 'Jl. Manyar Kertoarjo No. 15, Surabaya',
            ]),
            Customer::create([
                'name' => 'Siti Nurhaliza',
                'phone' => '081298765432',
                'email' => 'siti.nurhaliza@yahoo.com',
                'nik' => '3578024508920002',
                'driver_license_no' => 'SIM-357802-77662',
                'address' => 'Jl. Dharmahusada Indah No. 42, Surabaya',
            ]),
            Customer::create([
                'name' => 'Rizky Pratama',
                'phone' => '082134567891',
                'email' => 'rizky.pratama@outlook.com',
                'nik' => '3578031501950003',
                'driver_license_no' => 'SIM-357803-55443',
                'address' => 'Jl. Rungkut Asri Barat No. 8, Surabaya',
            ]),
            Customer::create([
                'name' => 'Dewi Anggraeni',
                'phone' => '085712345678',
                'email' => 'dewi.anggraeni@gmail.com',
                'nik' => '3578046011980004',
                'driver_license_no' => null, // Sewa motor atau mobil dengan sopir
                'address' => 'Jl. Ketintang Baru No. 22, Surabaya',
            ]),
        ];

        // ====================================================================
        // 7. Transaksi Rental Contoh di Berbagai Mitra
        // ====================================================================
        // Rental 1: Mobil Avanza di Surabaya Auto Trans (Confirmed, dengan sopir)
        $r1 = Rental::create([
            'booking_code' => 'RND-SBY-001',
            'customer_id' => $customers[0]->id,
            'vehicle_id' => $vehicles[0]->id, // Avanza di Surabaya Auto Trans
            'driver_id' => $drivers[0]->id, // Bambang Supriyadi (Sopir Surabaya Auto Trans)
            'start_date' => Carbon::now()->addDays(2)->toDateString(),
            'end_date' => Carbon::now()->addDays(4)->toDateString(), // 3 hari
            'status' => RentalStatus::Confirmed->value,
            'daily_rate_snapshot' => $vehicles[0]->daily_rate,
            'driver_fee_snapshot' => $drivers[0]->daily_fee,
            'total_amount' => 3 * ($vehicles[0]->daily_rate + $drivers[0]->daily_fee),
            'expires_at' => Carbon::now()->addHours(24),
        ]);
        Payment::create([
            'rental_id' => $r1->id,
            'type' => PaymentType::Full,
            'amount' => $r1->total_amount,
            'method' => 'transfer',
            'sender_name' => $customers[0]->name,
            'status' => PaymentStatus::Verified,
            'verified_at' => Carbon::now(),
        ]);

        // Rental 2: Motor Vario di Rungkut Motor Rent (Completed, lepas kunci)
        $r2 = Rental::create([
            'booking_code' => 'RND-RKT-002',
            'customer_id' => $customers[1]->id,
            'vehicle_id' => $vehicles[4]->id, // Vario 160 di Rungkut Motor Rent
            'driver_id' => null, // Motor lepas kunci
            'start_date' => Carbon::now()->subDays(5)->toDateString(),
            'end_date' => Carbon::now()->subDays(3)->toDateString(), // 3 hari
            'returned_at' => Carbon::now()->subDays(3)->setTime(16, 0),
            'status' => RentalStatus::Completed->value,
            'daily_rate_snapshot' => $vehicles[4]->daily_rate,
            'driver_fee_snapshot' => 0,
            'total_amount' => 3 * $vehicles[4]->daily_rate,
            'odometer_start' => 5000,
            'odometer_end' => 5120,
            'expires_at' => Carbon::now()->subDays(5)->addHours(24),
        ]);
        Payment::create([
            'rental_id' => $r2->id,
            'type' => PaymentType::Full,
            'amount' => $r2->total_amount,
            'method' => 'transfer',
            'sender_name' => $customers[1]->name,
            'status' => PaymentStatus::Verified,
            'verified_at' => Carbon::now()->subDays(5),
        ]);

        // Rental 3: Motor Vespa di Cahaya Scoot (Awaiting Verification)
        $r3 = Rental::create([
            'booking_code' => 'RND-CS-003',
            'customer_id' => $customers[2]->id,
            'vehicle_id' => $vehicles[15]->id, // Vespa Sprint di Cahaya Scoot
            'driver_id' => null,
            'start_date' => Carbon::now()->addDays(1)->toDateString(),
            'end_date' => Carbon::now()->addDays(2)->toDateString(), // 2 hari
            'status' => RentalStatus::AwaitingVerification->value,
            'daily_rate_snapshot' => $vehicles[15]->daily_rate,
            'driver_fee_snapshot' => 0,
            'total_amount' => 2 * $vehicles[15]->daily_rate,
            'expires_at' => Carbon::now()->addHours(20),
        ]);
        Payment::create([
            'rental_id' => $r3->id,
            'type' => PaymentType::Full,
            'amount' => $r3->total_amount,
            'method' => 'transfer',
            'sender_name' => $customers[2]->name,
            'status' => PaymentStatus::Pending,
        ]);
    }
}
