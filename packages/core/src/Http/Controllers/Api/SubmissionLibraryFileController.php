<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Files\DeleteLibraryFile;
use Pkp\Core\Actions\Files\SaveLibraryFile;
use Pkp\Core\Files\Download;
use Pkp\Core\Http\Requests\SaveLibraryFileRequest;
use Pkp\Core\Http\Resources\LibraryFileResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Submission;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Documents about one submission, e.g. a signed contract. */
final class SubmissionLibraryFileController
{
    public function index(Context $context, Submission $submission): AnonymousResourceCollection
    {
        return LibraryFileResource::collection($submission->libraryFiles()->orderBy('file_id')->get());
    }

    public function store(SaveLibraryFileRequest $request, Context $context, Submission $submission, SaveLibraryFile $save): JsonResponse
    {
        $file = $submission->libraryFiles()->make(['context_id' => $context->id]);

        return new LibraryFileResource($save->handle($file, $request->changes(), $request->upload()))->response()->setStatusCode(201);
    }

    public function show(Context $context, Submission $submission, LibraryFile $libraryFile): LibraryFileResource
    {
        return new LibraryFileResource($libraryFile);
    }

    public function update(SaveLibraryFileRequest $request, Context $context, Submission $submission, LibraryFile $libraryFile, SaveLibraryFile $save): LibraryFileResource
    {
        return new LibraryFileResource($save->handle($libraryFile, $request->changes(), $request->upload()));
    }

    public function destroy(Context $context, Submission $submission, LibraryFile $libraryFile, DeleteLibraryFile $delete): Response
    {
        $delete->handle($libraryFile);

        return response()->noContent();
    }

    public function content(Context $context, Submission $submission, LibraryFile $libraryFile, Download $download): StreamedResponse
    {
        return $download->send($libraryFile->path(), $libraryFile->downloadName(), $libraryFile->file_type);
    }
}
