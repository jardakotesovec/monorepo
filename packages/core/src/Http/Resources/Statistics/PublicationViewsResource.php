<?php

namespace Pkp\Core\Http\Resources\Statistics;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\SubmissionMetric;

/** @mixin SubmissionMetric */
final class PublicationViewsResource extends Resource
{
    public function toArray(Request $request): array
    {
        $publication = $this->submission->currentPublication;

        return [
            'submissionId' => $this->submission_id,
            'publicationId' => $publication->id,
            'title' => $publication->title->all(),
            'authorsShort' => $publication->authorsShort(),
            'url' => $publication->setRelation('submission', $this->submission)->url(),
            'publicationDate' => $publication->date_published?->toDateString(),
            'views' => self::views($this->resource),
        ];
    }

    /** @return array{total: int, abstract: int, files: int, pdf: int, html: int, other: int, jats: int} */
    public static function views(SubmissionMetric $row): array
    {
        $views = array_map(fn (string $name) => (int) $row->getAttribute($name), [
            'total' => 'total', 'abstract' => 'abstract_views', 'files' => 'file_views', 'pdf' => 'pdf_views', 'html' => 'html_views', 'jats' => 'jats_views',
        ]);

        return [...$views, 'other' => $views['files'] - $views['pdf'] - $views['html']];
    }
}
