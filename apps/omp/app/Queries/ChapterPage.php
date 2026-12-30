<?php

namespace App\Queries;

use App\Models\Chapter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Queries\WorkPage;

/** A chapter in one version of a book, with what its page shows. Nothing here is loaded later. */
final readonly class ChapterPage
{
    /**
     * @param  Collection<int, Chapter>  $inVersions  the same chapter in every published version that has a page for it, by
     *                                                the id of the version, the latest first
     */
    public function __construct(
        public Chapter $chapter,
        public WorkPage $book,
        public ?Doi $doi,
        public Collection $inVersions,
    ) {}

    /** The day on which this version of it came out. */
    public function published(): ?CarbonImmutable
    {
        return $this->dateOf($this->chapter);
    }

    public function firstPublished(): ?CarbonImmutable
    {
        $first = $this->inVersions->last();

        return $first === null ? $this->published() : $this->dateOf($first);
    }

    /** Where the present state of it is: its page in the current version, or the book if it is not there any more. */
    public function currentUrl(): string
    {
        $current = $this->book->submission->currentPublication ?? $this->chapter->publication;

        return $this->inVersions->get($current->id)?->url() ?? $current->url();
    }

    /** Its own day goes with it into the next version of the book, which then is no update. */
    public function isUpdate(): bool
    {
        return $this->published()?->toDateString() !== $this->firstPublished()?->toDateString();
    }

    /** Whether the chapter came with this version. */
    public function isFirst(Publication $version): bool
    {
        return $this->inVersions->keys()->last() === $version->id;
    }

    /** Whether the version is a later one, from which the chapter was taken out. */
    public function wasLeftOutOf(Publication $version): bool
    {
        $ids = $this->book->versions->pluck('publication_id')->all();

        return ! $this->inVersions->has($version->id)
            && array_search($version->id, $ids, true) < array_search($this->inVersions->keys()->last(), $ids, true);
    }

    /** Its own day only if each chapter of the book can have one. */
    private function dateOf(Chapter $chapter): ?CarbonImmutable
    {
        $own = $this->book->submission->getAttribute('has_chapter_dates') ? $chapter->publication_date : null;

        return $own ?? $chapter->publication->date_published;
    }
}
