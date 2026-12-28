<?php

namespace App\Http\Controllers\Api;

use App\Actions\Notes\AddNote;
use App\Http\Requests\AddNoteRequest;
use App\Http\Resources\NoteResource;
use App\Models\Journal;
use App\Models\Note;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** What the editorial team noted about a submission. Authors and reviewers do not see it. */
final class SubmissionNoteController
{
    /** Oldest first. */
    public function index(Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return NoteResource::collection($submission->notes()->with('user')->oldest('date_created')->oldest('note_id')->get()
            ->each->setRelation('owner', $submission));
    }

    public function store(AddNoteRequest $request, Journal $journal, Submission $submission, AddNote $add): JsonResponse
    {
        $note = $add->handle($submission, $request->user(), $request->validated('text'));

        return new NoteResource($note)->response()->setStatusCode(201);
    }

    public function destroy(Journal $journal, Submission $submission, Note $note): Response
    {
        $note->delete();

        return response()->noContent();
    }
}
