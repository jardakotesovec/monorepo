<?php

namespace App\Http\Resources\Statistics;

use App\Http\Resources\Resource;
use App\Models\SubmissionMetric;
use Illuminate\Http\Request;

/** @mixin SubmissionMetric */
final class ArticleViewsResource extends Resource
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

    /** @return array{total: int, abstract: int, galleys: int, pdf: int, html: int, other: int, jats: int} */
    public static function views(SubmissionMetric $row): array
    {
        $views = array_map(fn (string $name) => (int) $row->getAttribute($name), [
            'total' => 'total', 'abstract' => 'abstract_views', 'galleys' => 'galley_views', 'pdf' => 'pdf_views', 'html' => 'html_views', 'jats' => 'jats_views',
        ]);

        return [...$views, 'other' => $views['galleys'] - $views['pdf'] - $views['html']];
    }
}
