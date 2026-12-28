<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<User> */
final class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'username' => fake()->unique()->lexify('user????????'),
            'password' => 'secret-password',
            'email' => fake()->unique()->safeEmail(),
            'date_registered' => now(),
            'date_validated' => now(),
            'given_name' => ['en' => fake()->firstName()],
            'family_name' => ['en' => fake()->lastName()],
        ];
    }
}
