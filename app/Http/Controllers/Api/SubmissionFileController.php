<?php

namespace App\Http\Controllers\Api;

use App\Actions\Files\AddSubmissionFile;
use App\Actions\Files\CopySubmissionFile;
use App\Actions\Files\DeleteSubmissionFile;
use App\Actions\Files\LinkMediaVariants;
use App\Actions\Files\UpdateSubmissionFile;
use App\Http\Requests\CopySubmissionFileRequest;
use App\Http\Requests\LinkMediaVariantRequest;
use App\Http\Requests\ListSubmissionFilesRequest;
use App\Http\Requests\StoreSubmissionFileRequest;
use App\Http\Requests\UpdateSubmissionFileRequest;
use App\Http\Resources\SubmissionFileResource;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Queries\SubmissionFileQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** The files of a submission that the user can see, in every stage. */
final class SubmissionFileController
{
    /**
     * The files of a submission that the user may see, oldest first and not in pages.
     *
     * Dependent files, e.g. the images of a web page, are not among them. Ask
     * for them with `parentFileId`. `meta.canAddTo` has those of the wanted
     * `fileStages` to which the user can add a file, `meta.languages` those in
     * which a file can be named and described.
     */
    public function index(ListSubmissionFilesRequest $request, Journal $journal, Submission $submission, SubmissionFileQuery $files): AnonymousResourceCollection
    {
        return SubmissionFileResource::collection($files->get($submission, $request->user(), $request))
            ->additional(['meta' => [
                'canAddTo' => $request->stagesToAddTo(),
                /** @var list<string> */
                'languages' => $submission->metadataLocales(),
            ]]);
    }

    /**
     * Add an uploaded file to a stage.
     *
     * Some stages need the id of what the file is attached to: `reviewRoundId`,
     * `reviewAssignmentId`, `galleyId`, `publicationId` or `parentFileId`.
     */
    public function store(StoreSubmissionFileRequest $request, Journal $journal, Submission $submission, AddSubmissionFile $add): JsonResponse
    {
        Gate::authorize('create', [SubmissionFile::class, $submission, $request->stage(), $request->owner()]);

        $file = $add->handle($submission, $request->upload(), $request->stage(), $request->user(), $request->description(), $request->owner());

        return $this->resource($file)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Submission $submission, SubmissionFile $file): SubmissionFileResource
    {
        return $this->resource($file);
    }

    /** Change the metadata. A new file is sent to `revisions`. */
    public function update(UpdateSubmissionFileRequest $request, Journal $journal, Submission $submission, SubmissionFile $file, UpdateSubmissionFile $update): SubmissionFileResource
    {
        $update->handle($file, $request->description(), $request->user());

        return $this->resource($file);
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, SubmissionFile $file, DeleteSubmissionFile $delete): Response
    {
        $delete->handle($file, $request->user());

        return response()->noContent();
    }

    /** Copy a file to another stage, e.g. a submitted file to the files for the reviewers. */
    public function copy(CopySubmissionFileRequest $request, Journal $journal, Submission $submission, SubmissionFile $file, CopySubmissionFile $copy): JsonResponse
    {
        Gate::authorize('create', [SubmissionFile::class, $submission, $request->stage(), $request->owner()]);

        return $this->resource($copy->handle($file, $request->stage(), $request->user(), $request->owner()))->response()->setStatusCode(201);
    }

    /**
     * Link the web and the high resolution variant of a media file.
     *
     * The other file takes over the description of this one. `null` separates them.
     */
    public function linkVariant(LinkMediaVariantRequest $request, Journal $journal, Submission $submission, SubmissionFile $file, LinkMediaVariants $link): SubmissionFileResource
    {
        $link->handle($file, $request->variant(), $request->user());

        return $this->resource($file);
    }

    private function resource(SubmissionFile $file): SubmissionFileResource
    {
        return new SubmissionFileResource($file->load(SubmissionFileQuery::relations()));
    }
}
