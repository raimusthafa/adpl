<?php

namespace Database\Factories;

use App\Modules\IdentityAccess\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nim' => (string) fake()->unique()->numerify('1030225#####'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_CIVITAS,
            'phone' => fake()->phoneNumber(),
            'reputation_badge' => 'verified_civitas',
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'nim' => null,
            'role' => User::ROLE_ADMIN,
            'reputation_badge' => 'administrator',
        ]);
    }

    public function civitas(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_CIVITAS,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
