<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Erzeugt Test-Benutzer (nur für automatische Tests und Demodaten).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => Str::lower(fake()->unique()->bothify('nutzer####')),
            'email' => null,
            'role' => Role::Full,
            'is_active' => true,
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function employee(): static
    {
        return $this->state(fn () => ['role' => Role::Employee]);
    }

    public function readOnly(): static
    {
        return $this->state(fn () => ['role' => Role::ReadOnly]);
    }

    public function driver(): static
    {
        return $this->state(fn () => ['role' => Role::Driver]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
