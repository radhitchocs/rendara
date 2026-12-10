<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UnitSeeder::class,
            FacilitySeeder::class,
            GiriSantika2Seeder::class,
            AssetSeeder::class,
            UserSeeder::class,
            CourseScheduleSeeder::class,
            DemoBookingSeeder::class,
        ]);
    }
}
