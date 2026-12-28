<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\PublishPublication;
use App\Actions\Publications\UnpublishPublication;
use App\Http\Resources\Publications\PublicationResource;
use App\Http\Resources\Publications\PublishingResource;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Publications\PublishingCheck;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Whether a version can go online, and doing it. */
final readonly class PublishingController
{
    public function __construct(private PublishingCheck $check) {}

    public function show(Request $request, Journal $journal, Submission $submission, Publication $publication): PublishingResource
    {
        $publication->load(PublicationResource::RELATIONS);

        return new PublishingResource($publication, ...$this->check->check($publication, $request->user()));
    }

    /** Publish it, or schedule it for its issue. */
    public function publish(Request $request, Journal $journal, Submission $submission, Publication $publication, PublishPublication $publish): PublicationResource
    {
        $problems = $this->check->check($publication->load(PublicationResource::RELATIONS), $request->user())['problems'];

        // What is in the wrong state is a conflict, which the action finds.
        if (! $publication->status->isLocked() && ! $submission->isDraft() && ! $problems->isEmpty()) {
            throw ValidationException::withMessages($problems->all());
        }

        $publish->handle($publication, $request->user());

        return new PublicationResource($publication->fresh(PublicationResource::RELATIONS));
    }

    public function unpublish(Request $request, Journal $journal, Submission $submission, Publication $publication, UnpublishPublication $unpublish): PublicationResource
    {
        $unpublish->handle($publication, $request->user());

        return new PublicationResource($publication->fresh(PublicationResource::RELATIONS));
    }
}
