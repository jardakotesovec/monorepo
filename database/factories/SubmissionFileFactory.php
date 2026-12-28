<?php

namespace Database\Factories;

use App\Enums\FileStage;
use App\Models\Genre;
use App\Models\StoredFile;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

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
