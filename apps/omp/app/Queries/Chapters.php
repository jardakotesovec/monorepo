<?php

namespace App\Queries;

use App\Models\Chapter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;

/** Chapters that readers can open by themselves. */
final readonly class Chapters
{
    public function __construct(private Books $books) {}

    /** @param int $number that of its address: the chapter in the version for which it was written */
    public function find(Publication $publication, int $number): ?Chapter
    {
        return Chapter::withPage($publication)
            ->where(fn (Builder $chapters) => $chapters->where('source_chapter_id', $number)->orWhere('chapter_id', $number))
            ->first();
    }

    /** All that the page of this chapter shows. */
    public function page(Chapter $chapter): ChapterPage
    {
        $chapter->loadMissing(['doi', 'authors.affiliations', 'authors.roles', 'authors.creditRoles']);
        $book = $this->books->page($chapter->publication);
        $copies = Chapter::query()
            ->whereIn('publication_id', $book->versions->pluck('publication_id')->all())
            ->where(fn (Builder $chapters) => $chapters->where('source_chapter_id', $chapter->sourceId())->orWhere('chapter_id', $chapter->sourceId()))
            ->with('doi')->get()->keyBy('publication_id');
        $inVersions = $book->versions->keyBy('publication_id')
            ->map(fn (Publication $version) => $copies->get($version->id)?->setRelation('publication', $version))
            ->filter(fn (?Chapter $one) => $one?->isPage());

        return new ChapterPage($chapter, $book, $chapter->doi ?? $this->doiOfOtherVersion($chapter, $inVersions), $inVersions);
    }

    /** @param Collection<int, Chapter> $inVersions */
    private function doiOfOtherVersion(Chapter $chapter, Collection $inVersions): ?Doi
    {
        $settings = new DoiSettings($chapter->publication->submission->context);

        return $inVersions->first(fn (Chapter $one) => $one->doi !== null
            && $settings->family($one->publication) === $settings->family($chapter->publication))?->doi;
    }
}
