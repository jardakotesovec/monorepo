<?php

namespace App\Catalog;

use Illuminate\Support\Collection;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;

/** The pictures of books, series and categories. In lists they are small, in the size that the press has chosen. */
final readonly class Covers
{
    public function __construct(private PublicFiles $files) {}

    /** @return array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null */
    public function small(Press $press, Publication|Series|Category $of): ?array
    {
        return $this->filesOf($of)->describeSmall($press, $this->image($of), $press->cover_thumbnails_max_width, $press->cover_thumbnails_max_height);
    }

    /** @return array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null */
    public function full(Press $press, Publication|Series|Category $of): ?array
    {
        return $this->filesOf($of)->describe($press, $this->image($of));
    }

    /**
     * @param  Collection<int, Publication>  $books  with their submission and its press
     * @return Collection<int, array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null> small ones, by the id of the version
     */
    public function ofBooks(Collection $books): Collection
    {
        return $books->mapWithKeys(fn (Publication $book) => [$book->id => $this->small($book->submission->context, $book)]);
    }

    /** @return array<string, mixed>|null */
    private function image(Publication|Series|Category $of): ?array
    {
        return $of instanceof Publication ? $of->cover() : $of->getAttribute('image');
    }

    private function filesOf(Publication|Series|Category $of): PublicFiles
    {
        return $of instanceof Series ? self::filesOfSeries($this->files) : $this->files;
    }

    public static function filesOfSeries(PublicFiles $files): PublicFiles
    {
        return $files->in('series');
    }
}
