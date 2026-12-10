<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

/**
 * Unit pengelola FIK. Asumsi (belum diverifikasi lapangan): kelas & R. Seminar dikelola TU,
 * tiap laboratorium dikelola laborannya, persetujuan tingkat 2 oleh Wakil Dekan II.
 */
class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $fik = Unit::create(['code' => 'FIK', 'name' => 'Fakultas Ilmu Komputer', 'type' => 'fakultas']);

        $units = [
            ['TU-FIK', 'Tata Usaha FIK', 'tata_usaha'],
            ['WD2-FIK', 'Wakil Dekan II FIK', 'pimpinan'],
            ['PRODI-MTI', 'Program Studi Magister Teknologi Informasi', 'prodi'],
            ['LAB-FASILKOM', 'Fasilkom Lab', 'lab'],
            ['LAB-INSYDE', 'Laboratorium INSYDE', 'lab'],
            ['LAB-PPSTI', 'Laboratorium PPSTI', 'lab'],
            ['LAB-SOLUSI', 'Laboratorium SOLUSI', 'lab'],
            ['LAB-SCR', 'Laboratorium SCR', 'lab'],
            ['LAB-MSI', 'Laboratorium MSI', 'lab'],
            ['LAB-SAINSDATA', 'Laboratorium Sains Data', 'lab'],
            ['LAB-RBD', 'Laboratorium Rekayasa dan Bisnis Digital', 'lab'],
        ];

        foreach ($units as [$code, $name, $type]) {
            Unit::create(['code' => $code, 'name' => $name, 'type' => $type, 'parent_id' => $fik->id]);
        }
    }
}
