<?php

namespace App\Catalog;

use App\Models\Feature;
use App\Models\NewRelease;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;

/**
 * What the editors have chosen for one page of the catalog: the books that stand first, in their order, and the new
 * releases. The whole catalog has such a shelf, and so has each series and each category.
 *
 * All numbers are those of submissions. A book stays on the shelf while it is not online; the pages leave it out.
 */
final readonly class Shelf
{
    public function __construct(private Press|Series|Category $place) {}

    /** @return list<int> in their order */
    public function featured(): array
    {
        return $this->features()->pluck('submission_id')->all();
    }

    /** @return list<int> */
    public function newReleases(): array
    {
        return $this->releases()->pluck('submission_id')->all();
    }

    /** It becomes the first one, or is one like the others again. */
    public function feature(int $book, bool $isFeatured): void
    {
        $isFeatured
            ? $this->features()->firstOrCreate(['submission_id' => $book], ['seq' => (int) $this->features()->min('seq') - 1])
            : $this->features()->where('submission_id', $book)->delete();
    }

    public function release(int $book, bool $isNew): void
    {
        $isNew
            ? $this->releases()->firstOrCreate(['submission_id' => $book])
            : $this->releases()->where('submission_id', $book)->delete();
    }

    /** @param list<int> $books featured ones. Those that are not named come after them */
    public function order(array $books): void
    {
        $features = $this->features()->pluck('feature_id', 'submission_id');

        app(SaveOrder::class)->handle(
            $this->features(),
            array_map(fn (int $book) => $features[$book] ?? throw StateConflict::listChanged(), $books),
        );
    }

    /**
     * Puts the featured books first. Call it before anything else orders the query.
     *
     * @param  Builder<Publication>  $books
     * @return Builder<Publication>
     */
    public function featuredFirst(Builder $books): Builder
    {
        $featured = $this->featured();
        $places = implode(' ', array_map(fn (int $place, int $book) => "when $book then $place", array_keys($featured), $featured));

        return $featured === [] ? $books : $books->orderByRaw("case publications.submission_id $places else ".count($featured).' end');
    }

    /** Before the series or category is deleted. No foreign key does it. */
    public function clear(): void
    {
        $this->features()->delete();
        $this->releases()->delete();
    }

    /** @return MorphMany<Feature, covariant Press|Series|Category> */
    private function features(): MorphMany
    {
        return $this->place->morphMany(Feature::class, 'assoc')->orderBy('seq')->orderBy('feature_id');
    }

    /** @return MorphMany<NewRelease, covariant Press|Series|Category> */
    private function releases(): MorphMany
    {
        return $this->place->morphMany(NewRelease::class, 'assoc');
    }
}
