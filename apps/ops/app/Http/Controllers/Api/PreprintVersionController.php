<?php

namespace App\Http\Controllers\Api;

use App\Access\Posting;
use App\Actions\RelatePreprint;
use App\Enums\RelationStatus;
use App\Http\Requests\RelationRequest;
use App\Http\Requests\UpdatePreprintRequest;
use App\Http\Resources\PreprintVersionResource;
use App\Publications\ContentsOfVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Publications\CreateVersion;
use Pkp\Core\Actions\Publications\NumberVersion;
use Pkp\Core\Actions\Publications\PublishOnDate;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Actions\Publications\UpdatePublication;
use Pkp\Core\Http\Requests\Publications\VersionRequest;
use Pkp\Core\Http\Resources\Publications\PublicationResource;
use Pkp\Core\Http\Resources\Publications\PublishingResource;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Publications\PublishingCheck;

/** The versions of a preprint: changing, copying and posting them. The list of them is a part of the submission. */
final readonly class PreprintVersionController
{
    public function __construct(private PublishingCheck $check, private Posting $posting) {}

    public function show(Server $context, Submission $submission, Publication $publication): PreprintVersionResource
    {
        return new PreprintVersionResource($publication->load(PublicationResource::relations()));
    }

    public function update(UpdatePreprintRequest $request, Server $context, Submission $submission, Publication $publication, UpdatePublication $update): PreprintVersionResource
    {
        $update->handle($publication, $request->changes(), $request->user());

        return $this->describe($publication);
    }

    /** A new version made from this one, with copies of its galleys. */
    public function store(VersionRequest $request, Server $context, Submission $submission, Publication $publication, CreateVersion $create, ContentsOfVersion $contents): JsonResponse
    {
        $version = $create->handle(
            $publication,
            $request->stage(),
            $request->boolean('isMinor', true),
            $request->user(),
            copy: $contents->copy(...),
            reviewRoundIds: $request->validated('reviewRoundIds'),
        );

        return $this->describe($version)->response()->setStatusCode(201);
    }

    /** Say what kind of version this is. It gets the next number of its kind. */
    public function number(VersionRequest $request, Server $context, Submission $submission, Publication $publication, NumberVersion $number): PreprintVersionResource
    {
        $number->handle($publication, $request->stage(), $request->boolean('isMinor', true), $request->user());

        return $this->describe($publication);
    }

    /** Whether it can go online, and what an editor should know before. */
    public function publishing(Request $request, Server $context, Submission $submission, Publication $publication): JsonResponse
    {
        ['problems' => $problems, 'warnings' => $warnings] = $this->check($publication->load(PublicationResource::relations()), $request->user());
        $waits = PublishOnDate::waits($publication);
        $message = $waits
            ? __('publication.schedule.confirmation', ['date' => Dates::long($publication->date_published, $context)])
            : __('publication.publish.confirmation');

        $publishing = new PublishingResource($publication, $problems, $warnings, "$message {$this->relationOf($publication)}")->resolve($request);

        return response()->json(['data' => [
            ...$publishing,
            'outcome' => $waits ? 'scheduled' : 'published',
            // There is only one kind of version, and nothing else to decide.
            'needsDetails' => false,
            'can' => [...$publishing['can'], 'unpublish' => $request->user()->can('takeOffline', $publication) && $publication->status->isLocked()],
        ]]);
    }

    /** At once, or on its date if that is still to come. */
    public function publish(Request $request, Server $context, Submission $submission, Publication $publication, PublishOnDate $publish): PreprintVersionResource
    {
        $this->check->stop($publication, $this->check($publication, $request->user())['problems']);
        $publish->handle($publication, $request->user());

        return $this->describe($publication);
    }

    public function unpublish(Request $request, Server $context, Submission $submission, Publication $publication, UnpublishPublication $unpublish): PreprintVersionResource
    {
        $unpublish->handle($publication, $request->user());

        return $this->describe($publication);
    }

    /** Also when the version is online: the article often comes out later. */
    public function relate(RelationRequest $request, Server $context, Submission $submission, Publication $publication, RelatePreprint $relate): PreprintVersionResource
    {
        $relate->handle($publication, $request->status(), $request->validated('vorDoi'), $request->user());

        return $this->describe($publication);
    }

    /**
     * What stands in the way of a preprint: the reasons of the core and of plugins, then those of a server.
     *
     * @return array{problems: ProblemList, warnings: ProblemList}
     */
    private function check(Publication $publication, User $user): array
    {
        $found = $this->check->check($publication, $user);

        foreach ($this->posting->problems($user, $publication->submission) as $problem) {
            $found['problems']->add('screening', $problem);
        }

        return $found;
    }

    /** Whether it is a preprint of something that readers can have elsewhere, as HTML like the message. */
    private function relationOf(Publication $publication): string
    {
        return match (true) {
            // In 3.6 the DOI stayed when it was not published elsewhere any more.
            $publication->relation_status !== RelationStatus::Published => $publication->relation_status->label(),
            blank($publication->vor_doi) => __('publication.publish.relationStatus.published.noDoi'),
            default => __('publication.publish.relationStatus.published', ['vorDoi' => e($publication->vor_doi)]),
        };
    }

    private function describe(Publication $publication): PreprintVersionResource
    {
        return new PreprintVersionResource($publication->fresh(PublicationResource::relations()));
    }
}
