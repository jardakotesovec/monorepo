<?php

namespace CitationStyles\Omp;

use App\Publications\BookFacts;
use App\Queries\Chapters;
use CitationStyles\CitationData;
use CitationStyles\Cited;
use CitationStyles\KindOfWork;
use Illuminate\Http\Request;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\WorkPage;

/** A book of a press, which can have editors and appear in a series. */
final class Book extends KindOfWork
{
    public function __construct(private readonly Chapters $chapters) {}

    /** Its chapters are cited by themselves, too. */
    public function cited(WorkPage $work, Request $request): Cited
    {
        $number = $request->integer('chapterId');

        return $number === 0
            ? parent::cited($work, $request)
            : Chapter::cite($this->chapters->page($this->chapters->find($work->publication, $number) ?? abort(404)));
    }

    public function placeOf(Context $context): ?string
    {
        return $context->getAttribute('location');
    }

    public function csl(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return [
            'type' => 'book',
            'publisher' => $data->context,
            'editor' => $data->names(ContributorRoleType::Editor),
            'collection-title' => $facts->container,
            // A volume would be read as one of several of the book itself.
            'collection-number' => $facts->volume,
        ];
    }

    public function ris(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return [
            'TY' => 'BOOK',
            'A3' => $data->names(ContributorRoleType::Editor),
            'PB' => $data->context,
            'T3' => $facts->container,
            'M1' => $facts->volume,
            'SN' => [...BookFacts::isbns($data->work->publication), ...$facts->issns],
        ];
    }

    public function bibtex(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return ['book', [
            'editor' => $data->names(ContributorRoleType::Editor),
            'publisher' => $data->context,
            'series' => $facts->container,
            'volume' => $facts->volume,
            'isbn' => BookFacts::isbns($data->work->publication)[0] ?? null,
            'issn' => $facts->issns[0] ?? null,
        ]];
    }
}
