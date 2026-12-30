<?php

namespace App\Http\Resources\Publications;

use App\Enums\IssueAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Http\Resources\Publications\PublishingResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\ProblemList;
use Pkp\Galleys\Galley;

/**
 * Everything for the window in which an article is published: that of the core, and what concerns its issue. The same
 * loaded relations as ArticleVersionResource.
 *
 * @mixin Publication
 */
final class ArticlePublishingResource extends Resource
{
    public function __construct(Publication $publication, private readonly ProblemList $problems, private readonly ProblemList $warnings)
    {
        parent::__construct($publication);
    }

    public function toArray(Request $request): array
    {
        $assignment = IssueAssignment::of($this->resource);

        return [
            ...new PublishingResource($this->resource, $this->problems, $this->warnings, $this->message($this->resource, $assignment))->toArray($request),
            'outcome' => $assignment === IssueAssignment::WithIssue ? 'scheduled' : 'published',
            // Whether an editor should look at them first. Without details the version becomes the next version of record, and
            // appears without an issue. Who has looked at them has chosen an assignment, in a journal without issues `noIssue`.
            'needsDetails' => $this->version_stage === null || $this->issue_assignment === null || $this->date_published !== null,
            'issueAssignments' => $this->assignments($this->resource),
            /** @var list<array{title: string, item: string, value: string|null}> Public identifiers beside the DOI, with null for what has none yet. Nobody gives them out later. */
            'identifiers' => $this->identifiers($this->resource),
        ];
    }

    private function message(Publication $publication, ?IssueAssignment $assignment): string
    {
        return __(match ($assignment) {
            null, IssueAssignment::NoIssue => 'publication.publish.confirmation.issueLess',
            IssueAssignment::BeforeIssue => 'publication.publish.confirmation.continuousPublication',
            IssueAssignment::WithIssue => 'publication.publish.confirmation.futureIssue',
            IssueAssignment::PublishedIssue => 'publication.publish.confirmation.backIssue',
        }, ['issue' => e($publication->issue?->identification() ?? '')]);
    }

    /** @return list<array<string, mixed>> those for which there is an issue */
    private function assignments(Publication $publication): array
    {
        $states = $publication->submission->context->issues()->toBase()->distinct()->pluck('published')->map(fn ($published) => (bool) $published);

        return collect(IssueAssignment::cases())
            ->filter(fn (IssueAssignment $assignment) => $assignment->needsPublishedIssue() === null || $states->contains($assignment->needsPublishedIssue()))
            ->map(fn (IssueAssignment $assignment) => [
                'value' => Str::camel($assignment->name),
                'label' => $assignment->label(),
                // Which issues can be chosen for it. Null for none.
                'needsPublishedIssue' => $assignment->needsPublishedIssue(),
            ])
            ->values()->all();
    }

    /** @return list<array{title: string, item: string, value: string|null}> */
    private function identifiers(Publication $publication): array
    {
        $journal = $publication->submission->context;
        $describe = fn (PublicIdentifier $identifier, string $name, Publication|Galley $item) => [
            'title' => $identifier->title(), 'item' => $name, 'value' => $item->getAttribute($identifier->name()) ?: null,
        ];

        return [
            ...array_map(fn (PublicIdentifier $identifier) => $describe($identifier, __('common.publication'), $publication), app(PublicIdentifiers::class)->for(IdentifiedKind::WORK, $journal)),
            ...array_merge(...array_map(
                fn (PublicIdentifier $identifier) => $publication->galleys->map(fn (Galley $galley) => $describe($identifier, __('doi.editor.preview.galleys', ['galleyLabel' => $galley->label]), $galley))->all(),
                app(PublicIdentifiers::class)->for(IdentifiedKind::REPRESENTATION, $journal),
            )),
        ];
    }
}
