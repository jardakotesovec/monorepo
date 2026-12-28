<?php

namespace Database\Factories;

use App\Models\CreditRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CreditRole> */
final class CreditRoleFactory extends Factory
{
    protected $model = CreditRole::class;

    public function definition(): array
    {
        return [
            'credit_role_identifier' => 'https://credit.niso.org/contributor-roles/'.fake()->unique()->slug(2).'/',
        ];
    }
}
