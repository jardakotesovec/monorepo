<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Notes\AddNote;
use Pkp\Core\Http\Requests\AddNoteRequest;
use Pkp\Core\Http\Resources\NoteResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;

/** What the editorial team noted about a submission. Authors and reviewers do not see it. */
final class SubmissionNoteController
{
    /** Oldest first. */
    public function index(Context $context, Submission $submission): AnonymousResourceCollection
    {
        return NoteResource::collection($submission->notes()->with('user')->oldest('date_created')->oldest('note_id')->get()
            ->each->setRelation('owner', $submission));
    }

    public function store(AddNoteRequest $request, Context $context, Submission $submission, AddNote $add): JsonResponse
    {
        $note = $add->handle($submission, $request->user(), $request->validated('text'));

        return new NoteResource($note)->response()->setStatusCode(201);
    }

    public function destroy(Context $context, Submission $submission, Note $note): Response
    {
        $note->delete();

        return response()->noContent();
    }
}
