<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\User;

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
