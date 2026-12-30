<?php

namespace Tests;

use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;

/** A server without going the whole way to it: preprints that are online, in sections and categories. */
trait PostsPreprints
{
    protected function preprint(string $title, string $date, Section|Category ...$places): Submission
    {
        $submission = Submission::factory()->create(['context_id' => $this->server->id, 'status' => SubmissionStatus::Published]);
        $publication = $submission->currentPublication()->first();
        $publication->update([
            'title' => ['en' => $title], 'date_published' => $date, 'status' => PublicationStatus::Published,
            'section_id' => $this->server->sections()->firstOrFail()->id,
        ]);

        foreach ($places as $place) {
            $place instanceof Section ? $publication->update(['section_id' => $place->id]) : $publication->categories()->attach($place->id);
        }

        return $submission->refresh();
    }

    /** @param array<string, mixed> $attributes */
    protected function section(string $path, array $attributes = []): Section
    {
        return Section::create([
            'server_id' => $this->server->id, 'path' => $path, 'seq' => 1 + Section::query()->count(),
            'title' => ['en' => ucfirst($path)], 'abbreviation' => ['en' => strtoupper($path)], ...$attributes,
        ])->fresh();
    }

    /** @param array<string, mixed> $attributes */
    protected function category(string $path, array $attributes = []): Category
    {
        return Category::create(['context_id' => $this->server->id, 'path' => $path, 'title' => ['en' => ucfirst($path)], ...$attributes])->fresh();
    }
}
