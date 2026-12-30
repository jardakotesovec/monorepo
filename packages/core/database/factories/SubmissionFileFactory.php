<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** @extends Factory<SubmissionFile> */
final class SubmissionFileFactory extends Factory
{
    protected $model = SubmissionFile::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'file_id' => StoredFile::factory(),
            'genre_id' => fn (array $attributes) => Genre::factory()->state([
                'context_id' => Submission::find($attributes['submission_id'])->context_id,
            ]),
            'uploader_user_id' => User::factory(),
            'file_stage' => FileStage::Submission,
            'name' => ['en' => fake()->word().'.pdf'],
        ];
    }

    public function inStage(FileStage $stage): self
    {
        return $this->state(['file_stage' => $stage]);
    }
}
