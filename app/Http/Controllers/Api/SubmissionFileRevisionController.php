<?php

namespace App\Http\Controllers\Api;

use App\Actions\Files\ReviseSubmissionFile;
use App\Files\Download;
use App\Http\Requests\ReviseSubmissionFileRequest;
use App\Http\Resources\SubmissionFileResource;
use App\Http\Resources\SubmissionFileRevisionResource;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\SubmissionFileRevision;
use App\Queries\SubmissionFileQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What was uploaded for a file before. A new upload replaces the file, but the old ones are kept. */
final class SubmissionFileRevisionController
{
    /** The present file and those it replaced, newest first. */
    public function index(Journal $journal, Submission $submission, SubmissionFile $file): AnonymousResourceCollection
    {
        return SubmissionFileRevisionResource::collection(
            $file->revisions()->with('file')->get()->each->setRelation('submissionFile', $file),
        );
    }

    /** Replace the file by an upload. The answer is the submission file. */
    public function store(ReviseSubmissionFileRequest $request, Journal $journal, Submission $submission, SubmissionFile $file, ReviseSubmissionFile $revise): SubmissionFileResource
    {
        $revise->handle($file, $request->upload(), $request->user(), $request->description());

        return new SubmissionFileResource($file->load(SubmissionFileQuery::relations()));
    }

    public function content(Request $request, Journal $journal, Submission $submission, SubmissionFile $file, SubmissionFileRevision $revision, Download $download): StreamedResponse
    {
        $revision->setRelation('submissionFile', $file);

        return $download->send(
            $revision->file->path,
            $request->user()->fileRulesFor($submission)->nameFor($file, $revision->name()),
            $revision->file->mimetype,
            $request->boolean('inline'),
        );
    }
}
