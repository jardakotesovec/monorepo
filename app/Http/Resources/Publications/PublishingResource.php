<?php

namespace App\Http\Resources\Publications;

use App\Enums\IdentifiedKind;
use App\Enums\IssueAssignment;
use App\Extensions\Contracts\PublicIdentifier;
use App\Http\Resources\Resource;
use App\Identifiers\PublicIdentifiers;
use App\Models\Galley;
use App\Models\Publication;
use App\Publications\ProblemList;
use App\Publications\VersionNumbers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Everything for the window in which a version is published. The same loaded relations as PublicationResource.
 *
 * @mixin Publication
 */
final class PublishingResource extends Resource
{
    public function __construct(Publication $publication, private readonly ProblemList $problems, private readonly ProblemList $warnings)
    {
        parent::__construct($publication);
    }

    public function toArray(Request $request): array
    {
        $assignment = $this->issueAssignment();

        return [
            'publicationId' => $this->id,
            'status' => $this->enum($this->status),
            // What would happen now.
            'outcome' => $assignment === IssueAssignment::WithIssue ? 'scheduled' : 'published',
            'message' => $this->problems->isEmpty() ? $this->message($assignment) : __('publication.publish.requirements'),
            'problems' => $this->problems->describe(),
            'warnings' => $this->warnings->describe(),
            // Whether an editor should look at them first. Without details the version becomes the next
            // version of record, and appears without an issue. Who has looked at them has chosen an
            // assignment, in a journal without issues `noIssue`.
            'needsDetails' => $this->version_stage === null || $this->issue_assignment === null || $this->date_published !== null,
            'issueAssignments' => $this->issueAssignments(),
            'versions' => $this->versions(),
            /** @var list<array{title: string, item: string, value: string|null}> Public identifiers beside the DOI, with null for what has none yet. Nobody gives them out later. */
            'identifiers' => $this->identifiers(),
            'can' => [
                'publish' => Gate::allows('publish', $this->resource)
                    && $this->problems->isEmpty()
                    && ! $this->submission->isDraft()
                    && ! $this->status->isLocked(),
                'unpublish' => Gate::allows('publish', $this->resource) && $this->status->isLocked(),
            ],
        ];
    }

    private function message(?IssueAssignment $assignment): string
    {
        return __(match ($assignment) {
            null, IssueAssignment::NoIssue => 'publication.publish.confirmation.issueLess',
            IssueAssignment::BeforeIssue => 'publication.publish.confirmation.continuousPublication',
            IssueAssignment::WithIssue => 'publication.publish.confirmation.futureIssue',
            IssueAssignment::PublishedIssue => 'publication.publish.confirmation.backIssue',
        }, ['issue' => e($this->issue?->identification() ?? '')]);
    }

    /** @return list<array<string, mixed>> those for which there is an issue */
    private function issueAssignments(): array
    {
        $states = $this->submission->journal->issues()->toBase()->distinct()->pluck('published')->map(fn ($published) => (bool) $published);

        return collect(IssueAssignment::cases())
            ->filter(fn (IssueAssignment $assignment) => $assignment->needsPublishedIssue() === null || $states->contains($assignment->needsPublishedIssue()))
            ->map(fn (IssueAssignment $assignment) => [
                'value' => $this->enum($assignment),
                'label' => $assignment->label(),
                // Which issues can be chosen for it. Null for none.
                'needsPublishedIssue' => $assignment->needsPublishedIssue(),
            ])
            ->values()->all();
    }

    /** @return list<array{title: string, item: string, value: string|null}> */
    private function identifiers(): array
    {
        $journal = $this->submission->journal;
        $identifiers = app(PublicIdentifiers::class);
        $describe = fn (PublicIdentifier $identifier, string $name, Publication|Galley $item) => [
            'title' => $identifier->title(), 'item' => $name, 'value' => $item->getAttribute($identifier->name()) ?: null,
        ];

        return [
            ...array_map(fn (PublicIdentifier $identifier) => $describe($identifier, __('common.publication'), $this->resource), $identifiers->for(IdentifiedKind::Publication, $journal)),
            ...array_merge(...array_map(
                fn (PublicIdentifier $identifier) => $this->galleys->map(fn (Galley $galley) => $describe($identifier, __('doi.editor.preview.galleys', ['galleyLabel' => $galley->label]), $galley))->all(),
                $identifiers->for(IdentifiedKind::Galley, $journal),
            )),
        ];
    }

    /** @return list<array<string, mixed>> the numbers this version could get */
    private function versions(): array
    {
        return app(VersionNumbers::class)->choices($this->submission, except: $this->resource);
    }
}
