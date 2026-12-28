<?php

namespace Database\Factories;

use App\Enums\ContributorRoleType;
use App\Models\ContributorRole;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContributorRole> */
final class ContributorRoleFactory extends Factory
{
    protected $model = ContributorRole::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'contributor_role_identifier' => ContributorRoleType::Author,
            'name' => ['en' => 'Author'],
        ];
    }
}
