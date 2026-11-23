<?php

namespace Database\Factories;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' Rental';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'description' => fake()->paragraph(),
            'address' => fake()->address(),
            // Default around Surabaya (-7.2575, 112.7521)
            'latitude' => fake()->latitude(-7.35, -7.22),
            'longitude' => fake()->longitude(112.70, 112.82),
            'phone' => '08'.fake()->numerify('##########'),
            'whatsapp' => '628'.fake()->numerify('#########'),
            'instagram' => '@'.Str::slug($name, ''),
            'logo_path' => null,
            'cover_path' => null,
            'opening_hours' => [
                'senin' => ['open' => '08:00', 'close' => '21:00'],
                'selasa' => ['open' => '08:00', 'close' => '21:00'],
                'rabu' => ['open' => '08:00', 'close' => '21:00'],
                'kamis' => ['open' => '08:00', 'close' => '21:00'],
                'jumat' => ['open' => '08:00', 'close' => '21:00'],
                'sabtu' => ['open' => '08:00', 'close' => '22:00'],
                'minggu' => ['open' => '09:00', 'close' => '18:00'],
            ],
            'bank_name' => fake()->randomElement(['Bank Central Asia (BCA)', 'Bank Mandiri', 'Bank Rakyat Indonesia (BRI)']),
            'bank_account_no' => fake()->numerify('##########'),
            'bank_account_holder' => $name,
            'is_active' => true,
        ];
    }
}
