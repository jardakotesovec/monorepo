<?php

namespace App\Http\Resources\Statistics;

use App\Http\Resources\Resource;
use App\Models\IssueMetric;
use Illuminate\Http\Request;

/** @mixin IssueMetric */
final class IssueViewsResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'issueId' => $this->issue_id,
            'identification' => $this->issue->identification(),
            'url' => $this->issue->url(),
            'publicationDate' => $this->issue->date_published?->toDateString(),
            'views' => [
                'total' => (int) $this->getAttribute('total'),
                'contents' => (int) $this->getAttribute('contents_views'),
                'galleys' => (int) $this->getAttribute('galley_views'),
            ],
        ];
    }
}
