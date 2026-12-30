<?php

namespace Pkp\Galleys\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

/** @extends Factory<Galley> */
final class GalleyFactory extends Factory
{
    protected $model = Galley::class;

    public function definition(): array
    {
        return [
            'publication_id' => Publication::factory(),
            'submission_file_id' => fn (array $attributes) => SubmissionFile::factory()->inStage(FileStage::Galley)->state([
                'submission_id' => Publication::find($attributes['publication_id'])->submission_id,
            ]),
            'locale' => 'en',
            'label' => 'PDF',
        ];
    }

    public function configure(): self
    {
        return $this->afterCreating(function (Galley $galley) {
            SubmissionFile::whereKey($galley->submission_file_id)->whereNull('assoc_id')
                ->update(['assoc_type' => $galley->getMorphClass(), 'assoc_id' => $galley->id]);
        });
    }

    public function remote(): self
    {
        return $this->state(['submission_file_id' => null, 'remote_url' => 'https://example.org/article.pdf']);
    }
}
