<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Mahasiswa,
            'unit_id' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function role(Role $role, ?Unit $unit = null): static
    {
        return $this->state(fn () => ['role' => $role, 'unit_id' => $unit?->id]);
    }
}
