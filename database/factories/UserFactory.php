<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seed factory felhasználókhoz (random username/email + hash-elt jelszó).
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    // Megosztott bcrypt hash a 'password' jelszóhoz, hogy ne hash-eljünk újra minden seed sorhoz
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'username' => fake()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'is_admin' => false,
        ];
    }

    // State: hitelesítetlen e-mail (email_verified_at = null)
    public function unverified(): static
    {
        return $this->state(fn(array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
