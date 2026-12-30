<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Pkp\Core\Actions\Notes\AddNote;
use Pkp\Core\Http\Requests\AddNoteRequest;
use Pkp\Core\Http\Resources\NoteResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;

/** What the editorial team noted about one file. */
final class SubmissionFileNoteController
{
    /** Oldest first. `meta.sourceNotes` has those on the file of which this one is a copy. */
    public function index(Request $request, Context $context, Submission $submission, SubmissionFile $file): AnonymousResourceCollection
    {
        $source = $submission->files()->find($file->source_submission_file_id);

        return NoteResource::collection($this->notesOn($file))->additional(['meta' => [
            'sourceNotes' => NoteResource::collection($source && $request->user()->can('viewHistory', $source) ? $this->notesOn($source) : []),
        ]]);
    }

    public function store(AddNoteRequest $request, Context $context, Submission $submission, SubmissionFile $file, AddNote $add): JsonResponse
    {
        $note = $add->handle($file, $request->user(), $request->validated('text'));

        return new NoteResource($note)->response()->setStatusCode(201);
    }

    public function destroy(Context $context, Submission $submission, SubmissionFile $file, Note $note): Response
    {
        $note->delete();

        return response()->noContent();
    }

    /** @return Collection<int, Note> */
    private function notesOn(SubmissionFile $file): Collection
    {
        return $file->notes()->with('user')->oldest('date_created')->oldest('note_id')->get()->each->setRelation('owner', $file);
    }
}
