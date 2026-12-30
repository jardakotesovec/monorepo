<?php

namespace Pkp\Core\Counter;

use Pkp\Core\Models\Contributor;
use Pkp\Core\Support\Html;

/** A work in the words of the standard. */
final class WorkInReport
{
    /** @return array<string, mixed> */
    public static function of(ReportRow $row, ReportRequest $request, string $publisher): array
    {
        $publication = $row->publication;
        $platform = $request->platform;

        return [
            'Title' => Html::text($publication->mainTitle($publication->submission->locale)),
            'Platform' => $platform->name,
            'Publisher' => $publisher,
            'Item_ID' => [
                $platform->proprietary($publication->submission_id),
                ...($publication->doi ? [['Type' => 'DOI', 'Value' => $publication->doi->doi]] : []),
            ],
            ...($request->shows('Authors') && $publication->contributors->isNotEmpty() ? [
                'Item_Contributors' => $publication->contributors->map(fn (Contributor $author) => array_filter([
                    'Type' => 'Author', 'Name' => $author->name(), 'Identifier' => $author->orcid,
                ]))->values()->all(),
            ] : []),
            ...($request->shows('Publication_Date') ? ['Item_Dates' => [['Type' => 'Publication_Date', 'Value' => $row->datePublished]]] : []),
            // The standard knows no version that comes before the one of record.
            ...($request->shows('Article_Version') ? ['Item_Attributes' => [['Type' => 'Article_Version', 'Value' => 'VoR']]] : []),
        ];
    }
}
