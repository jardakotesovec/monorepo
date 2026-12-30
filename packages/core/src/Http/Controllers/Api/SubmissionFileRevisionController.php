<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Actions\Files\ReviseSubmissionFile;
use Pkp\Core\Files\Download;
use Pkp\Core\Http\Requests\ReviseSubmissionFileRequest;
use Pkp\Core\Http\Resources\SubmissionFileResource;
use Pkp\Core\Http\Resources\SubmissionFileRevisionResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionFileRevision;
use Pkp\Core\Queries\SubmissionFileQuery;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What was uploaded for a file before. A new upload replaces the file, but the old ones are kept. */
final class SubmissionFileRevisionController
{
    /** The present file and those it replaced, newest first. */
    public function index(Context $context, Submission $submission, SubmissionFile $file): AnonymousResourceCollection
    {
        return SubmissionFileRevisionResource::collection(
            $file->revisions()->with('file')->get()->each->setRelation('submissionFile', $file),
        );
    }

    /** Replace the file by an upload. The answer is the submission file. */
    public function store(ReviseSubmissionFileRequest $request, Context $context, Submission $submission, SubmissionFile $file, ReviseSubmissionFile $revise): SubmissionFileResource
    {
        $revise->handle($file, $request->upload(), $request->user(), $request->description());

        return new SubmissionFileResource($file->load(SubmissionFileQuery::relations()));
    }

    public function content(Request $request, Context $context, Submission $submission, SubmissionFile $file, SubmissionFileRevision $revision, Download $download): StreamedResponse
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
