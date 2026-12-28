<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\IssueFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IssueFile> */
final class IssueFileFactory extends Factory
{
    protected $model = IssueFile::class;

    public function definition(): array
    {
        return [
            'issue_id' => Issue::factory(),
            'file_name' => fake()->unique()->lexify('????????????').'.pdf',
            'original_file_name' => fake()->word().'.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
        ];
    }
}
