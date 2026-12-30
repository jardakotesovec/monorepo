<?php

namespace Tests;

use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;

/** A catalog without going the whole way to it: books that are online, in series and categories. */
trait ShelvesBooks
{
    protected function book(string $title, string $date, Series|Category ...$places): Submission
    {
        $submission = Submission::factory()->create(['context_id' => $this->press->id, 'status' => SubmissionStatus::Published]);
        $publication = $submission->currentPublication()->first();
        $publication->update(['title' => ['en' => $title], 'date_published' => $date, 'status' => PublicationStatus::Published]);

        foreach ($places as $place) {
            $place instanceof Series ? $publication->update(['series_id' => $place->id]) : $publication->categories()->attach($place->id);
        }

        return $submission->refresh();
    }

    /** @param array<string, mixed> $attributes */
    protected function series(string $path, array $attributes = []): Series
    {
        return Series::create(['press_id' => $this->press->id, 'path' => $path, 'seq' => 1 + Series::query()->count(), 'title' => ['en' => ucfirst($path)], ...$attributes])->fresh();
    }

    /** @param array<string, mixed> $attributes */
    protected function category(string $path, array $attributes = []): Category
    {
        return Category::create(['context_id' => $this->press->id, 'path' => $path, 'title' => ['en' => ucfirst($path)], ...$attributes])->fresh();
    }
}
