<?php

namespace App\Queries;

use App\Catalog\Shelf;
use App\Enums\CatalogOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Queries\Concerns\QueriesFields;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Queries\Works;

/** Books as readers find them: each once, with its current version. */
final readonly class Books
{
    use QueriesFields;

    /** What lists of books show. Load it with the query. */
    public const array SUMMARY = ['submission.context', 'section', 'contributors.roles'];

    private const array PAGE = [
        'section', 'termRows', 'citations', 'dataCitations', 'doi',
        'contributors.affiliations', 'contributors.roles', 'contributors.creditRoles',
        'chapters.authors', 'chapters.doi', 'publicationFormats.files.file', 'publicationFormats.doi', 'publicationFormats.identificationCodes', 'publicationFormats.publicationDates',
    ];

    public function __construct(private Works $works) {}

    /** @return Builder<Publication> what the page of the whole catalog, of a series or of a category lists: the featured ones first, then in the order that the editors chose */
    public function of(Press|Series|Category $place): Builder
    {
        return $this->ordered(new Shelf($place)->featuredFirst($this->in($place)->with(self::SUMMARY)), $this->orderOf($place));
    }

    /** @return Builder<Publication> only those that stand first there, in their order */
    public function featured(Press|Series|Category $place): Builder
    {
        $shelf = new Shelf($place);

        return $shelf->featuredFirst($this->in($place)->with(self::SUMMARY)->whereIn('publications.submission_id', $shelf->featured()));
    }

    /** @return Builder<Publication> the newest first */
    public function newReleases(Press|Series|Category $place): Builder
    {
        return $this->ordered(
            $this->in($place)->with(self::SUMMARY)->whereIn('publications.submission_id', new Shelf($place)->newReleases()),
            CatalogOrder::PublicationDateDesc,
        );
    }

    /** @return Collection<int, Series> with a book for readers, in the order of the press */
    public function series(Press $press): Collection
    {
        return $press->sections()->whereIn('series_id', $this->in($press)->select('series_id'))->orderBy('seq')->orderBy('series_id')->get();
    }

    /** All that the page of this version shows. */
    public function page(Publication $publication): WorkPage
    {
        return $this->works->page($publication, self::PAGE);
    }

    /** @return Builder<Publication> in no order yet */
    private function in(Press|Series|Category $place): Builder
    {
        return match (true) {
            $place instanceof Press => $this->works->online()->whereRelation('submission', 'context_id', $place->id),
            $place instanceof Series => $this->works->online()->where('series_id', $place->id),
            $place instanceof Category => $this->works->inCategory($place),
        };
    }

    /** A series that has no order of its own has that of the catalog. */
    private function orderOf(Press|Series|Category $place): CatalogOrder
    {
        return match (true) {
            $place instanceof Category => $place->getAttribute('sort_option'),
            $place instanceof Series => CatalogOrder::tryFrom((string) $place->sort_option) ?? $this->orderOf($place->context),
            $place instanceof Press => CatalogOrder::tryFrom((string) $place->catalog_sort_option),
        } ?? CatalogOrder::PublicationDateDesc;
    }

    /**
     * @param  Builder<Publication>  $books
     * @return Builder<Publication>
     */
    private function ordered(Builder $books, CatalogOrder $order): Builder
    {
        $direction = $order->direction();

        match ($order) {
            CatalogOrder::TitleAsc, CatalogOrder::TitleDesc => $this->orderByField($books, 'title', $direction),
            CatalogOrder::SeriesPositionAsc, CatalogOrder::SeriesPositionDesc => $this->orderByPosition($books, $direction),
            CatalogOrder::PublicationDateAsc, CatalogOrder::PublicationDateDesc => $books->orderBy('publications.date_published', $direction),
        };

        return $books->orderBy('publications.publication_id', $direction);
    }

    /**
     * The position in a series is free text, such as "Book 10". The first number in it counts, so that this one comes
     * after "Book 9". Books without a number are the last.
     *
     * @param  Builder<Publication>  $books
     */
    private function orderByPosition(Builder $books, string $direction): void
    {
        $number = DB::getDriverName() === 'pgsql'
            ? "cast(substring(publications.series_position from '[0-9]{1,9}') as integer)"
            : "cast(nullif(regexp_substr(publications.series_position, '[0-9]{1,9}'), '') as unsigned)";

        $books->orderByRaw("$number is null")->orderByRaw("$number $direction")->orderBy('publications.series_position', $direction);
    }
}
