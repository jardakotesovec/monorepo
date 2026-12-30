<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContributorRole;

/** @extends Factory<ContributorRole> */
final class ContributorRoleFactory extends Factory
{
    protected $model = ContributorRole::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'contributor_role_identifier' => ContributorRoleType::Author,
            'name' => ['en' => 'Author'],
        ];
    }
}
