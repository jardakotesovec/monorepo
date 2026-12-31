<?php

namespace Pkp\Core\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** One version of a work with everything around it. Nothing here is loaded later. */
final readonly class WorkPage
{
    /**
     * @param  Collection<int, Publication>  $versions  published ones, the latest first, with the number of
     *                                                  approved comments in `user_comments_count`
     * @param  CarbonImmutable|null  $firstPublished  the day on which the first of them was
     */
    public function __construct(
        public Publication $publication,
        public Submission $submission,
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

    /** Whether readers had an earlier version, maybe on the same day. */
    public function isUpdate(): bool
    {
        return $this->versions->isNotEmpty() && ! $this->publication->is($this->versions->last());
    }

    /** What the address of the work has after `article/view/` or the like, see ApplicationDefinition::workPath(). Others are sent there. */
    public function address(): string
    {
        return $this->submission->currentPublication?->url_path ?: (string) $this->submission->id;
    }
}
