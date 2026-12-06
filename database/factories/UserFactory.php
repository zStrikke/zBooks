<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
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
            'username' => fake()->unique()->regexify('[a-z][a-z0-9_]{5,14}'),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Con el modo estricto (#310), leer un atributo que el modelo no tiene en memoria
            // falla, y actingAs() trata al usuario como uno que viene de la base de datos. Los
            // valores por defecto están en User::$attributes; aquí, las columnas que pueden ser null
            'privacy_accepted_at' => null,
            'privacy_version' => null,
            'avatar' => null,
            'bio' => null,
            // Sin valor por defecto en la base de datos (#281): se pone a propósito
            'gender' => Gender::Unspecified,
        ];
    }

    /**
     * Con un rol base (#220): `User::factory()->withRole(Role::Admin)->create()`.
     */
    public function withRole(Role $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role));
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
