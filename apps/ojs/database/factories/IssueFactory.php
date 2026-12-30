<?php

namespace Database\Factories;

use App\Enums\IssueAccess;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context as Journal;

/** @extends Factory<Issue> */
final class IssueFactory extends Factory
{
    protected $model = Issue::class;

    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'volume' => fake()->numberBetween(1, 50),
            'number' => (string) fake()->numberBetween(1, 12),
            'year' => fake()->numberBetween(2000, 2030),
            'published' => false,
            'access_status' => IssueAccess::Open,
            'show_volume' => true,
            'show_number' => true,
            'show_year' => true,
        ];
    }

    public function published(): self
    {
        return $this->state(['published' => true, 'date_published' => now()]);
    }
}
