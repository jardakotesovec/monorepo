<?php

namespace App\Http\Controllers\Api;

use App\Actions\Notes\AddNote;
use App\Http\Requests\AddNoteRequest;
use App\Http\Resources\NoteResource;
use App\Models\Journal;
use App\Models\Note;
use App\Models\Submission;
use App\Models\SubmissionFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/** What the editorial team noted about one file. */
final class SubmissionFileNoteController
{
    /** Oldest first. `meta.sourceNotes` has those on the file of which this one is a copy. */
    public function index(Request $request, Journal $journal, Submission $submission, SubmissionFile $file): AnonymousResourceCollection
    {
        $source = $submission->files()->find($file->source_submission_file_id);

        return NoteResource::collection($this->notesOn($file))->additional(['meta' => [
            'sourceNotes' => NoteResource::collection($source && $request->user()->can('viewHistory', $source) ? $this->notesOn($source) : []),
        ]]);
    }

    public function store(AddNoteRequest $request, Journal $journal, Submission $submission, SubmissionFile $file, AddNote $add): JsonResponse
    {
        $note = $add->handle($file, $request->user(), $request->validated('text'));

        return new NoteResource($note)->response()->setStatusCode(201);
    }

    public function destroy(Journal $journal, Submission $submission, SubmissionFile $file, Note $note): Response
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
