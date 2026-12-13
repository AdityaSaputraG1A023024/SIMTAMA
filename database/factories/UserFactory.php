<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => 'mahasiswa',
            // Dosen uji memenuhi syarat semua peran tim, kecuali ditimpa.
            'jabatan_akademik' => fn (array $attributes) => $attributes['role'] === 'mahasiswa' ? null : 'lektor',
            'pendidikan_terakhir' => fn (array $attributes) => $attributes['role'] === 'mahasiswa' ? null : 'S2',
            'homebase_informatika' => fn (array $attributes) => $attributes['role'] !== 'mahasiswa',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'profile_completed' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
