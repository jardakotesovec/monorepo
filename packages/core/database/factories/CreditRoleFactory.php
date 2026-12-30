<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\CreditRole;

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
