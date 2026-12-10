<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\AssetStock;
use App\Models\Room;
use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * // TODO: verifikasi lapangan — inventaris contoh (placeholder) sampai daftar resmi dari TU/laboran
 * diimpor lewat panel admin. Semua baris is_verified = false.
 */
class AssetSeeder extends Seeder
{
    public function run(): void
    {
        $units = Unit::pluck('id', 'code');
        $rooms = Room::pluck('id', 'code');

        $assets = [
            ['TU-FIK', 'GS2-TU', 'PRJ-TU-01', 'Proyektor Portabel #1', 'Proyektor', 1, 6500000],
            ['TU-FIK', 'GS2-TU', 'PRJ-TU-02', 'Proyektor Portabel #2', 'Proyektor', 1, 6500000],
            ['TU-FIK', 'GS2-TU', 'PRJ-TU-03', 'Proyektor Portabel #3', 'Proyektor', 1, 6500000],
            ['TU-FIK', 'GS2-TU', 'CAM-TU-01', 'Kamera Mirrorless', 'Kamera', 2, 12000000],
            ['TU-FIK', 'GS2-TU', 'MIC-TU-01', 'Mikrofon Wireless (set)', 'Audio', 1, 2500000],
            ['TU-FIK', 'GS2-TU', 'SPK-TU-01', 'Speaker Portabel', 'Audio', 1, 3000000],
            ['TU-FIK', 'GS2-TU', 'LPT-TU-01', 'Laptop Presentasi', 'Laptop', 2, 11000000],
            ['LAB-INSYDE', 'GS2-LAB-INSYDE', 'VR-INS-01', 'VR Headset', 'VR', 2, 9000000],
            ['LAB-INSYDE', 'GS2-LAB-INSYDE', 'LPT-INS-01', 'Laptop Praktikum #1', 'Laptop', 1, 9000000],
            ['LAB-INSYDE', 'GS2-LAB-INSYDE', 'LPT-INS-02', 'Laptop Praktikum #2', 'Laptop', 1, 9000000],
            ['LAB-SAINSDATA', 'GS2-LAB-SAINSDATA', 'TAB-SD-01', 'Tablet Gambar', 'Tablet', 1, 4000000],
            ['LAB-RBD', 'GS2-LAB-RBD', 'CAM-RBD-01', 'Kamera Konten', 'Kamera', 2, 10000000],
        ];

        foreach ($assets as [$unit, $room, $code, $name, $category, $levels, $value]) {
            Asset::create([
                'unit_id' => $units[$unit],
                'room_id' => $rooms[$room],
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'approval_levels' => $levels,
                'estimated_value' => $value,
                'is_verified' => false,
            ]);
        }

        $stocks = [
            ['TU-FIK', 'GS2-TU', 'HDMI-TU', 'Kabel HDMI 5 m', 'Kabel', 10, 'buah'],
            ['TU-FIK', 'GS2-TU', 'TERM-TU', 'Terminal listrik', 'Kelistrikan', 8, 'buah'],
            ['TU-FIK', 'GS2-TU', 'CLICK-TU', 'Pointer presentasi', 'Presentasi', 5, 'buah'],
            ['TU-FIK', 'GS2-TU', 'KURSI-TU', 'Kursi lipat', 'Perabot', 50, 'buah'],
            ['LAB-INSYDE', 'GS2-LAB-INSYDE', 'ARD-INS', 'Kit Arduino', 'Elektronika', 15, 'set'],
        ];

        foreach ($stocks as [$unit, $room, $code, $name, $category, $quantity, $label]) {
            AssetStock::create([
                'unit_id' => $units[$unit],
                'room_id' => $rooms[$room],
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'quantity' => $quantity,
                'unit_label' => $label,
                'is_verified' => false,
            ]);
        }
    }
}
