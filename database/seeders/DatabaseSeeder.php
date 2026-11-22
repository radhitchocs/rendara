<?php

namespace Database\Seeders;

use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\PenaltyType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\Transmission;
use App\Enums\VehicleStatus;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Maintenance;
use App\Models\Payment;
use App\Models\Penalty;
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
        // 1. Users (1 Admin + 1 Staff)
        $admin = User::firstOrCreate(
            ['email' => config('rendara.demo.admin.email', 'admin@rendara.com')],
            [
                'name' => config('rendara.demo.admin.name', 'Administrator Rendara'),
                'password' => Hash::make(config('rendara.demo.admin.password', 'password')),
                'role' => Role::Admin,
                'email_verified_at' => now(),
            ]
        );

        $staff = User::firstOrCreate(
            ['email' => config('rendara.demo.staff.email', 'staff@rendara.com')],
            [
                'name' => config('rendara.demo.staff.name', 'Staff Operasional'),
                'password' => Hash::make(config('rendara.demo.staff.password', 'password')),
                'role' => Role::Staff,
                'email_verified_at' => now(),
            ]
        );

        // 2. 5 Vehicle Categories
        $categoriesData = [
            ['name' => 'City Car', 'slug' => 'city-car'],
            ['name' => 'MPV Keluarga', 'slug' => 'mpv-keluarga'],
            ['name' => 'SUV Tangguh', 'slug' => 'suv-tangguh'],
            ['name' => 'Sedan Premium', 'slug' => 'sedan-premium'],
            ['name' => 'Minibus Wisata', 'slug' => 'minibus-wisata'],
        ];

        $categories = [];
        foreach ($categoriesData as $data) {
            $categories[$data['slug']] = VehicleCategory::firstOrCreate(
                ['slug' => $data['slug']],
                ['name' => $data['name']]
            );
        }

        // 3. 12 Vehicles
        $vehiclesData = [
            // City Car
            [
                'category_id' => $categories['city-car']->id,
                'plate_number' => 'B 1042 KLA',
                'brand' => 'Honda',
                'model' => 'Brio Satya E',
                'year' => 2022,
                'transmission' => Transmission::Automatic,
                'seats' => 5,
                'fuel_type' => 'Bensin',
                'daily_rate' => 350000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Mobil lincah hemat bahan bakar, sangat cocok untuk mobilitas perkotaan Jakarta dan sekitarnya.',
            ],
            [
                'category_id' => $categories['city-car']->id,
                'plate_number' => 'B 2189 SSM',
                'brand' => 'Toyota',
                'model' => 'Yaris GR Sport',
                'year' => 2023,
                'transmission' => Transmission::Automatic,
                'seats' => 5,
                'fuel_type' => 'Bensin',
                'daily_rate' => 450000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Hatchback sporty dengan suspensi nyaman dan fitur hiburan modern lengkap.',
            ],

            // MPV Keluarga
            [
                'category_id' => $categories['mpv-keluarga']->id,
                'plate_number' => 'B 1872 UZX',
                'brand' => 'Toyota',
                'model' => 'Avanza 1.5 G CVT',
                'year' => 2023,
                'transmission' => Transmission::Automatic,
                'seats' => 7,
                'fuel_type' => 'Bensin',
                'daily_rate' => 450000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Kendaraan keluarga serbaguna dengan kabin lapang dan konsumsi bahan bakar yang sangat efisien.',
            ],
            [
                'category_id' => $categories['mpv-keluarga']->id,
                'plate_number' => 'B 2490 TYN',
                'brand' => 'Mitsubishi',
                'model' => 'Xpander Ultimate',
                'year' => 2023,
                'transmission' => Transmission::Automatic,
                'seats' => 7,
                'fuel_type' => 'Bensin',
                'daily_rate' => 500000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'MPV modern dengan peredaman kabin senyap dan kenyamanan berkendara layaknya sedan.',
            ],
            [
                'category_id' => $categories['mpv-keluarga']->id,
                'plate_number' => 'B 1156 WQC',
                'brand' => 'Toyota',
                'model' => 'Kijang Innova Zenix 2.0 V',
                'year' => 2023,
                'transmission' => Transmission::Automatic,
                'seats' => 7,
                'fuel_type' => 'Bensin',
                'daily_rate' => 750000,
                'status' => VehicleStatus::Rented, // Currently rented in seeder
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Generasi terbaru Kijang Innova dengan platform TNGA, kabin mewah dan panoramic sunroof.',
            ],
            [
                'category_id' => $categories['mpv-keluarga']->id,
                'plate_number' => 'B 1983 JKL',
                'brand' => 'Toyota',
                'model' => 'Innova Reborn 2.4 G Diesel',
                'year' => 2021,
                'transmission' => Transmission::Manual,
                'seats' => 7,
                'fuel_type' => 'Diesel',
                'daily_rate' => 600000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Mesin diesel 2GD bertenaga dan tangguh melibas berbagai kondisi jalan luar kota.',
            ],

            // SUV Tangguh
            [
                'category_id' => $categories['suv-tangguh']->id,
                'plate_number' => 'B 1284 ZAA',
                'brand' => 'Toyota',
                'model' => 'Fortuner 2.8 VRZ 4x2',
                'year' => 2023,
                'transmission' => Transmission::Automatic,
                'seats' => 7,
                'fuel_type' => 'Diesel',
                'daily_rate' => 1100000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'SUV bongsor dengan mesin 2.800 cc bertenaga besar, gagah untuk perjalanan dinas maupun pribadi.',
            ],
            [
                'category_id' => $categories['suv-tangguh']->id,
                'plate_number' => 'B 2039 PLM',
                'brand' => 'Mitsubishi',
                'model' => 'Pajero Sport Dakar 4x2',
                'year' => 2022,
                'transmission' => Transmission::Automatic,
                'seats' => 7,
                'fuel_type' => 'Diesel',
                'daily_rate' => 1100000,
                'status' => VehicleStatus::Rented, // Currently rented
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Desain Dynamic Shield agresif didukung transmisi 8-percepatan responsif.',
            ],
            [
                'category_id' => $categories['suv-tangguh']->id,
                'plate_number' => 'B 1650 MNO',
                'brand' => 'Honda',
                'model' => 'CR-V 1.5 Turbo Prestige',
                'year' => 2022,
                'transmission' => Transmission::Automatic,
                'seats' => 7,
                'fuel_type' => 'Bensin',
                'daily_rate' => 950000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Kenyamanan monocoque SUV perkotaan dengan teknologi keselamatan Honda Sensing.',
            ],

            // Sedan Premium
            [
                'category_id' => $categories['sedan-premium']->id,
                'plate_number' => 'B 1001 RFS',
                'brand' => 'Toyota',
                'model' => 'Camry 2.5 V',
                'year' => 2022,
                'transmission' => Transmission::Automatic,
                'seats' => 5,
                'fuel_type' => 'Bensin',
                'daily_rate' => 1500000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Sedan eksekutif elegan dengan ruang kaki lega di baris kedua, standar kenyamanan VIP.',
            ],

            // Minibus Wisata
            [
                'category_id' => $categories['minibus-wisata']->id,
                'plate_number' => 'B 7789 BCD',
                'brand' => 'Toyota',
                'model' => 'HiAce Commuter',
                'year' => 2021,
                'transmission' => Transmission::Manual,
                'seats' => 15,
                'fuel_type' => 'Diesel',
                'daily_rate' => 1200000,
                'status' => VehicleStatus::Maintenance, // Currently under maintenance
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Kapasitas maksimal 15 penumpang dengan AC double blower hingga kursi paling belakang.',
            ],
            [
                'category_id' => $categories['minibus-wisata']->id,
                'plate_number' => 'B 7123 PQR',
                'brand' => 'Toyota',
                'model' => 'HiAce Premio Luxury',
                'year' => 2023,
                'transmission' => Transmission::Manual,
                'seats' => 12,
                'fuel_type' => 'Diesel',
                'daily_rate' => 1500000,
                'status' => VehicleStatus::Available,
                'photo_path' => 'images/car-placeholder.svg',
                'description' => 'Desain semi-bonnet modern dengan kursi captain seat empuk, ideal untuk rombongan keluarga eksekutif.',
            ],
        ];

        $vehicles = [];
        foreach ($vehiclesData as $vData) {
            $vehicles[$vData['plate_number']] = Vehicle::firstOrCreate(
                ['plate_number' => $vData['plate_number']],
                $vData
            );
        }

        // 4. 3 Drivers
        $driversData = [
            [
                'name' => 'Bambang Supriyadi',
                'phone' => '08123456701',
                'daily_fee' => 150000,
                'is_active' => true,
            ],
            [
                'name' => 'Agus Kurniawan',
                'phone' => '08123456702',
                'daily_fee' => 200000,
                'is_active' => true,
            ],
            [
                'name' => 'Hendra Setiawan',
                'phone' => '08123456703',
                'daily_fee' => 175000,
                'is_active' => true,
            ],
        ];

        $drivers = [];
        foreach ($driversData as $dData) {
            $drivers[] = Driver::firstOrCreate(['phone' => $dData['phone']], $dData);
        }

        // 5. 15 Customers
        $customersData = [
            ['name' => 'Ahmad Hidayat', 'phone' => '081112223301', 'email' => 'ahmad.h@gmail.com', 'nik' => '3171010101900001', 'driver_license_no' => '123456789001', 'address' => 'Jl. Kebon Jeruk No. 12, Jakarta Barat'],
            ['name' => 'Siti Nurhaliza', 'phone' => '081112223302', 'email' => 'siti.nur@yahoo.com', 'nik' => '3171010202920002', 'driver_license_no' => '123456789002', 'address' => 'Jl. Tebet Timur Dalam No. 45, Jakarta Selatan'],
            ['name' => 'Budi Santoso', 'phone' => '081112223303', 'email' => 'budi.santoso@outlook.com', 'nik' => '3171010303880003', 'driver_license_no' => null, 'address' => 'Jl. Rawamangun Muka No. 8, Jakarta Timur'],
            ['name' => 'Dewi Lestari', 'phone' => '081112223304', 'email' => 'dewi.lestari@gmail.com', 'nik' => '3171010404950004', 'driver_license_no' => '123456789004', 'address' => 'Jl. Cempaka Putih No. 19, Jakarta Pusat'],
            ['name' => 'Rian Pratama', 'phone' => '081112223305', 'email' => 'rian.pratama@gmail.com', 'nik' => '3171010505910005', 'driver_license_no' => '123456789005', 'address' => 'Jl. Kelapa Gading Boulevard No. 88, Jakarta Utara'],
            ['name' => 'Eko Prasetyo', 'phone' => '081112223306', 'email' => 'eko.p@perusahaan.co.id', 'nik' => '3171010606870006', 'driver_license_no' => '123456789006', 'address' => 'Jl. Margonda Raya No. 120, Depok'],
            ['name' => 'Maya Anggraini', 'phone' => '081112223307', 'email' => 'maya.ang@gmail.com', 'nik' => '3171010707940007', 'driver_license_no' => null, 'address' => 'Jl. Pajajaran No. 34, Bogor'],
            ['name' => 'Fajar Nugraha', 'phone' => '081112223308', 'email' => 'fajar.nugraha@gmail.com', 'nik' => '3171010808930008', 'driver_license_no' => '123456789008', 'address' => 'Jl. Bintaro Utama Sektor 9, Tangerang Selatan'],
            ['name' => 'Putri Ayu', 'phone' => '081112223309', 'email' => 'putri.ayu@gmail.com', 'nik' => '3171010909960009', 'driver_license_no' => '123456789009', 'address' => 'Jl. Serpong Raya No. 56, Tangerang'],
            ['name' => 'Dedi Irawan', 'phone' => '081112223310', 'email' => 'dedi.irawan@gmail.com', 'nik' => '3171011010850010', 'driver_license_no' => '123456789010', 'address' => 'Jl. Juanda No. 77, Bekasi'],
            ['name' => 'Rina Wijaya', 'phone' => '081112223311', 'email' => 'rina.w@gmail.com', 'nik' => '3171011111970011', 'driver_license_no' => null, 'address' => 'Jl. Gatot Subroto No. 101, Jakarta Selatan'],
            ['name' => 'Bayu Saputra', 'phone' => '081112223312', 'email' => 'bayu.s@gmail.com', 'nik' => '3171011212890012', 'driver_license_no' => '123456789012', 'address' => 'Jl. Boulevard BSD No. 22, Tangerang'],
            ['name' => 'Lestari Handayani', 'phone' => '081112223313', 'email' => 'lestari.h@gmail.com', 'nik' => '3171011301910013', 'driver_license_no' => '123456789013', 'address' => 'Jl. Surya Kencana No. 5, Bogor'],
            ['name' => 'Yoga Pratama', 'phone' => '081112223314', 'email' => 'yoga.p@gmail.com', 'nik' => '3171011402930014', 'driver_license_no' => '123456789014', 'address' => 'Jl. Boulevard Harapan Indah No. 3, Bekasi'],
            ['name' => 'Indah Permatasari', 'phone' => '081112223315', 'email' => 'indah.p@gmail.com', 'nik' => '3171011503950015', 'driver_license_no' => null, 'address' => 'Jl. Senopati No. 89, Jakarta Selatan'],
        ];

        $customers = [];
        foreach ($customersData as $cData) {
            $customers[] = Customer::firstOrCreate(['nik' => $cData['nik']], $cData);
        }

        // 6. Maintenances
        // Ongoing maintenance for HiAce Commuter
        Maintenance::firstOrCreate(
            ['vehicle_id' => $vehicles['B 7789 BCD']->id, 'started_at' => Carbon::now()->subDays(3)->toDateString()],
            [
                'description' => 'Servis berkala 40.000 km dan penggantian kampas rem serta shockbreaker belakang.',
                'cost' => 1850000,
                'finished_at' => null, // Ongoing -> vehicle is Maintenance
            ]
        );

        // Past completed maintenance
        Maintenance::firstOrCreate(
            ['vehicle_id' => $vehicles['B 1872 UZX']->id, 'started_at' => Carbon::now()->subDays(30)->toDateString()],
            [
                'description' => 'Ganti oli mesin sintetis dan filter udara.',
                'cost' => 650000,
                'finished_at' => Carbon::now()->subDays(29)->toDateString(),
            ]
        );

        // 7. Seed Rentals across various statuses
        $today = Carbon::today();

        // 7.1 Completed Rental with verified payment
        $cRental1 = Rental::firstOrCreate(
            ['booking_code' => 'RND-CMP001'],
            [
                'customer_id' => $customers[0]->id,
                'vehicle_id' => $vehicles['B 1042 KLA']->id, // Brio
                'driver_id' => null,
                'start_date' => (clone $today)->subDays(10)->toDateString(),
                'end_date' => (clone $today)->subDays(7)->toDateString(),
                'returned_at' => (clone $today)->subDays(7)->setTime(16, 0),
                'status' => RentalStatus::Completed,
                'daily_rate_snapshot' => 350000,
                'driver_fee_snapshot' => 0,
                'total_amount' => 1400000, // 4 days * 350k
                'odometer_start' => 25100,
                'odometer_end' => 25420,
                'notes' => 'Mobil dikembalikan tepat waktu dalam kondisi bersih prima.',
            ]
        );
        Payment::firstOrCreate(
            ['rental_id' => $cRental1->id, 'type' => PaymentType::Full],
            [
                'amount' => 1400000,
                'method' => 'transfer',
                'sender_name' => $customers[0]->name,
                'proof_path' => null,
                'status' => PaymentStatus::Verified,
                'verified_by' => $admin->id,
                'verified_at' => (clone $today)->subDays(11),
            ]
        );

        // 7.2 Completed Rental with LATE return (trigger will auto-create penalty if returned_at > end_date)
        $cRental2 = Rental::firstOrCreate(
            ['booking_code' => 'RND-LAT002'],
            [
                'customer_id' => $customers[1]->id,
                'vehicle_id' => $vehicles['B 2189 SSM']->id, // Yaris
                'driver_id' => $drivers[0]->id, // with driver Bambang
                'start_date' => (clone $today)->subDays(6)->toDateString(),
                'end_date' => (clone $today)->subDays(4)->toDateString(),
                // returned 1 day late -> returned_at subDays(3)
                'returned_at' => (clone $today)->subDays(3)->setTime(14, 0),
                'status' => RentalStatus::Completed,
                'daily_rate_snapshot' => 450000,
                'driver_fee_snapshot' => 150000,
                'total_amount' => 1800000, // 3 days * 600k
                'odometer_start' => 18300,
                'odometer_end' => 18650,
                'notes' => 'Pengembalian terlambat 1 hari karena macet jalur Puncak.',
            ]
        );
        Payment::firstOrCreate(
            ['rental_id' => $cRental2->id, 'type' => PaymentType::Full],
            [
                'amount' => 1800000,
                'method' => 'transfer',
                'sender_name' => $customers[1]->name,
                'status' => PaymentStatus::Verified,
                'verified_by' => $staff->id,
                'verified_at' => (clone $today)->subDays(7),
            ]
        );
        // Ensure late penalty exists
        Penalty::firstOrCreate(
            ['rental_id' => $cRental2->id, 'type' => PenaltyType::Late],
            [
                'amount' => 450000 * 1.5, // 1 day * 450k * 1.5 = 675000
                'notes' => 'Denda keterlambatan 1 hari',
            ]
        );

        // 7.3 Active Rental 1 (Innova Zenix)
        $actRental1 = Rental::firstOrCreate(
            ['booking_code' => 'RND-ACT003'],
            [
                'customer_id' => $customers[2]->id,
                'vehicle_id' => $vehicles['B 1156 WQC']->id, // Zenix
                'driver_id' => $drivers[1]->id, // Agus
                'start_date' => (clone $today)->subDays(1)->toDateString(),
                'end_date' => (clone $today)->addDays(2)->toDateString(),
                'returned_at' => null,
                'status' => RentalStatus::Active,
                'daily_rate_snapshot' => 750000,
                'driver_fee_snapshot' => 200000,
                'total_amount' => 3800000, // 4 days * 950k
                'odometer_start' => 12500,
                'notes' => 'Perjalanan dinas keluarga ke Bandung.',
            ]
        );
        Payment::firstOrCreate(
            ['rental_id' => $actRental1->id, 'type' => PaymentType::Full],
            [
                'amount' => 3800000,
                'method' => 'transfer',
                'sender_name' => $customers[2]->name,
                'status' => PaymentStatus::Verified,
                'verified_by' => $admin->id,
                'verified_at' => (clone $today)->subDays(2),
            ]
        );

        // 7.4 Active Rental 2 (Pajero Sport)
        $actRental2 = Rental::firstOrCreate(
            ['booking_code' => 'RND-ACT004'],
            [
                'customer_id' => $customers[3]->id,
                'vehicle_id' => $vehicles['B 2039 PLM']->id, // Pajero
                'driver_id' => null,
                'start_date' => (clone $today)->toDateString(),
                'end_date' => (clone $today)->addDays(3)->toDateString(),
                'returned_at' => null,
                'status' => RentalStatus::Active,
                'daily_rate_snapshot' => 1100000,
                'driver_fee_snapshot' => 0,
                'total_amount' => 4400000, // 4 days * 1.1m
                'odometer_start' => 31200,
                'notes' => 'Liburan ke Anyer.',
            ]
        );
        Payment::firstOrCreate(
            ['rental_id' => $actRental2->id, 'type' => PaymentType::Full],
            [
                'amount' => 4400000,
                'method' => 'transfer',
                'sender_name' => $customers[3]->name,
                'status' => PaymentStatus::Verified,
                'verified_by' => $staff->id,
                'verified_at' => (clone $today)->subDays(1),
            ]
        );

        // 7.5 Confirmed Rental (Upcoming)
        $confRental = Rental::firstOrCreate(
            ['booking_code' => 'RND-CNF005'],
            [
                'customer_id' => $customers[4]->id,
                'vehicle_id' => $vehicles['B 1284 ZAA']->id, // Fortuner
                'driver_id' => $drivers[2]->id, // Hendra
                'start_date' => (clone $today)->addDays(3)->toDateString(),
                'end_date' => (clone $today)->addDays(5)->toDateString(),
                'returned_at' => null,
                'status' => RentalStatus::Confirmed,
                'daily_rate_snapshot' => 1100000,
                'driver_fee_snapshot' => 175000,
                'total_amount' => 3825000, // 3 days * 1275k
                'notes' => 'Acara pernikahan di Bogor.',
            ]
        );
        Payment::firstOrCreate(
            ['rental_id' => $confRental->id, 'type' => PaymentType::Full],
            [
                'amount' => 3825000,
                'method' => 'transfer',
                'sender_name' => $customers[4]->name,
                'status' => PaymentStatus::Verified,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]
        );

        // 7.6 Awaiting Verification Rental (Has payment proof waiting for review!)
        $awaitRental = Rental::firstOrCreate(
            ['booking_code' => 'RND-AWT006'],
            [
                'customer_id' => $customers[5]->id,
                'vehicle_id' => $vehicles['B 2490 TYN']->id, // Xpander
                'driver_id' => null,
                'start_date' => (clone $today)->addDays(4)->toDateString(),
                'end_date' => (clone $today)->addDays(6)->toDateString(),
                'returned_at' => null,
                'status' => RentalStatus::AwaitingVerification,
                'daily_rate_snapshot' => 500000,
                'driver_fee_snapshot' => 0,
                'total_amount' => 1500000, // 3 days * 500k
                'notes' => 'Mohon diverifikasi pembayaran transfer BCA.',
                'expires_at' => now()->addHours(20),
            ]
        );
        Payment::firstOrCreate(
            ['rental_id' => $awaitRental->id, 'status' => PaymentStatus::Pending],
            [
                'type' => PaymentType::Full,
                'amount' => 1500000,
                'method' => 'transfer',
                'sender_name' => 'Eko Prasetyo',
                'proof_path' => 'images/car-placeholder.svg', // sample proof
                'status' => PaymentStatus::Pending,
            ]
        );

        // 7.7 Pending Payment Rental
        Rental::firstOrCreate(
            ['booking_code' => 'RND-PND007'],
            [
                'customer_id' => $customers[6]->id,
                'vehicle_id' => $vehicles['B 1650 MNO']->id, // CR-V
                'driver_id' => null,
                'start_date' => (clone $today)->addDays(7)->toDateString(),
                'end_date' => (clone $today)->addDays(9)->toDateString(),
                'returned_at' => null,
                'status' => RentalStatus::PendingPayment,
                'daily_rate_snapshot' => 950000,
                'driver_fee_snapshot' => 0,
                'total_amount' => 2850000, // 3 days * 950k
                'notes' => 'Menunggu transfer dari pelanggan.',
                'expires_at' => now()->addHours(22),
            ]
        );

        // 7.8 Cancelled Rental (Slot freed)
        Rental::firstOrCreate(
            ['booking_code' => 'RND-CAN008'],
            [
                'customer_id' => $customers[7]->id,
                'vehicle_id' => $vehicles['B 1001 RFS']->id, // Camry
                'driver_id' => null,
                'start_date' => (clone $today)->addDays(1)->toDateString(),
                'end_date' => (clone $today)->addDays(2)->toDateString(),
                'returned_at' => null,
                'status' => RentalStatus::Cancelled,
                'daily_rate_snapshot' => 1500000,
                'driver_fee_snapshot' => 0,
                'total_amount' => 3000000,
                'notes' => 'Pelanggan membatalkan pesanan karena perubahan jadwal rapat.',
            ]
        );
    }
}
