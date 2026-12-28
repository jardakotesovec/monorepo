<?php

namespace App\Queries;

use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\Submission;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** One version of an article with everything around it. Nothing here is loaded later. */
final readonly class ArticlePage
{
    /**
     * @param  Collection<int, Galley>  $galleys  the article itself
     * @param  Collection<int, Galley>  $supplementaryGalleys
     * @param  Collection<int, Publication>  $versions  published ones, the latest first, with the number of
     *                                                  approved comments in `user_comments_count`
     * @param  CarbonImmutable|null  $firstPublished  the day on which the first of them was
     */
    public function __construct(
        public Publication $publication,
        public Submission $submission,
        public ?Issue $issue,
        public Collection $galleys,
        public Collection $supplementaryGalleys,
        public ?Doi $doi,
        public Collection $versions,
        public ?CarbonImmutable $firstPublished,
    ) {}

    public function isCurrent(): bool
    {
        return $this->publication->id === $this->submission->current_publication_id;
    }

    /** Readers are sent to the current version. A new version that is not published yet is not outdated. */
    public function isOutdated(): bool
    {
        return $this->publication->isPublished() && ! $this->isCurrent();
    }

    /** What the address of the article has after `article/view/`. Others are sent there. */
    public function address(): string
    {
        return $this->submission->currentPublication?->url_path ?: (string) $this->submission->id;
    }
}
