<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Satu akun demo per peran. Kata sandi semua akun: "password" (ganti di produksi). */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $units = Unit::pluck('id', 'code');

        $users = [
            ['Superadmin SIPinjam', 'superadmin@sipinjam.test', Role::Superadmin, null, null],
            ['Wakil Dekan II (demo)', 'pimpinan@sipinjam.test', Role::Pimpinan, 'WD2-FIK', null],
            ['Staf Tata Usaha (demo)', 'tu@sipinjam.test', Role::Tu, 'TU-FIK', null],
            ['Laboran INSYDE (demo)', 'laboran@sipinjam.test', Role::Laboran, 'LAB-INSYDE', null],
            ['Laboran Sains Data (demo)', 'laboran.sainsdata@sipinjam.test', Role::Laboran, 'LAB-SAINSDATA', null],
            ['Dosen (demo)', 'dosen@sipinjam.test', Role::Dosen, null, '198001012005011001'],
            ['Himpunan Mahasiswa Informatika (demo)', 'ormawa@sipinjam.test', Role::Ormawa, null, null],
            ['Mahasiswa (demo)', 'mahasiswa@sipinjam.test', Role::Mahasiswa, null, '23081010001'],
            ['Mahasiswa Kedua (demo)', 'mahasiswa2@sipinjam.test', Role::Mahasiswa, null, '23081010002'],
        ];

        foreach ($users as [$name, $email, $role, $unit, $identity]) {
            User::create([
                'name' => $name,
                'email' => $email,
                'password' => 'password',
                'role' => $role,
                'unit_id' => $unit ? $units[$unit] : null,
                'identity_number' => $identity,
            ]);
        }
    }
}
