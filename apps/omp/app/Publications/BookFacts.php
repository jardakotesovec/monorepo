<?php

namespace App\Publications;

use App\Models\IdentificationCode;
use App\Models\PublicationFormat;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkDescription;
use Pkp\Core\Publications\WorkFacts;

/** A book can appear in a series, and in several formats with an ISBN for each. */
final class BookFacts implements WorkFacts
{
    public function of(Publication $book): WorkDescription
    {
        $series = $book->section;

        return $series === null ? new WorkDescription : new WorkDescription(
            container: implode(': ', array_filter([$series->name()->best(), $series->getAttribute('subtitle')->best()], filled(...))),
            volume: $book->series_position ?: null,
            issns: array_values(array_filter([$series->online_issn, $series->print_issn])),
        );
    }

    /** @return list<string> of the formats that readers can get, without hyphens. relations() loads them too */
    public static function isbns(Publication $book): array
    {
        return $book->getRelationValue('publicationFormats')->toBase()
            ->filter(fn (PublicationFormat $format) => $format->isOffered())
            ->flatMap(fn (PublicationFormat $format) => $format->identificationCodes)
            ->filter(fn (IdentificationCode $code) => $code->isIsbn())
            ->map(fn (IdentificationCode $code) => (string) preg_replace('/[^0-9X]/', '', strtoupper($code->value)))
            ->unique()->values()->all();
    }

    public function orcidType(): null
    {
        return null;
    }

    public function relations(): array
    {
        return ['submission.context', 'section', 'publicationFormats.identificationCodes'];
    }
}
