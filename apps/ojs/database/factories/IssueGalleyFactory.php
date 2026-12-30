<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\IssueFile;
use App\Models\IssueGalley;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IssueGalley> */
final class IssueGalleyFactory extends Factory
{
    protected $model = IssueGalley::class;

    public function definition(): array
    {
        return [
            'issue_id' => Issue::factory(),
            'file_id' => fn (array $attributes) => IssueFile::factory()->state(['issue_id' => $attributes['issue_id']]),
            'locale' => 'en',
            'label' => 'PDF',
        ];
    }
}
