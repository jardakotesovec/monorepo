<?php

namespace App\Catalog;

use Illuminate\Support\Collection;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;

/** A book in the list of the editors, and what they have chosen for it on one page of the catalog. */
final readonly class CatalogEntry
{
    /** @param array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null $cover */
    public function __construct(public Publication $book, public bool $isFeatured, public bool $isNewRelease, public ?array $cover) {}

    /**
     * @param  Collection<int, Publication>  $books  with their submission and its press
     * @return Collection<int, self>
     */
    public static function on(Press|Series|Category $place, Collection $books): Collection
    {
        $shelf = new Shelf($place);
        $featured = $shelf->featured();
        $new = $shelf->newReleases();
        $covers = app(Covers::class)->ofBooks($books);

        return $books->map(fn (Publication $book) => new self(
            $book,
            in_array($book->submission_id, $featured, true),
            in_array($book->submission_id, $new, true),
            $covers[$book->id],
        ));
    }
}
