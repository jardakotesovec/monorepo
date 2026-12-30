<?php

namespace App\Http\Resources\Publications;

use App\Enums\IssueAssignment;
use App\Enums\PublicationAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Http\Resources\Publications\PublicationResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Publication;

/**
 * One version of an article: that of the core, and its place in an issue. Load PublicationResource::relations() before.
 *
 * @mixin Publication
 */
final class ArticleVersionResource extends Resource
{
    public function toArray(Request $request): array
    {
        $version = new PublicationResource($this->resource);

        return [
            ...$version->toArray($request),
            // Reviewers get neither.
            ...Gate::allows('viewDetails', $this->resource) ? [
                'issueId' => $this->issue_id,
                'issueAssignment' => $this->enum(IssueAssignment::of($this->resource)),
                'access' => $this->enum(PublicationAccess::of($this->resource)),
                'requirements' => [...$version->requirements(), ...$this->requirementsOfJournals()],
                // What the journal sets if the version has no rights of its own when it is published.
                'defaultRights' => $this->defaultRights($version),
            ] : [],
        ];
    }

    /** @return array{copyrightHolder: array<string, string>, copyrightYear: int|null, licenseUrl: string|null, copyrightYearBasis: string} the year comes from the issue or the submission */
    private function defaultRights(PublicationResource $version): array
    {
        return [...$version->defaultRights(), 'copyrightYearBasis' => $this->submission->context->copyright_year_basis];
    }

    /** @return array{galleyPublisherId: bool, articleNumber: bool, access: bool} further fields that the forms of a version need */
    private function requirementsOfJournals(): array
    {
        $journal = $this->submission->context;

        return [
            'galleyPublisherId' => in_array('galley', $journal->enable_publisher_id, true),
            'articleNumber' => $journal->enable_article_number,
            // Whether the article can be open although the journal, or its issue, is not.
            'access' => $journal->publishing_mode === PublishingMode::Subscription,
        ];
    }
}
