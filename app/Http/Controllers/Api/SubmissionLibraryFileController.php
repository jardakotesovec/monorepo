<?php

namespace App\Http\Controllers\Api;

use App\Actions\Files\DeleteLibraryFile;
use App\Actions\Files\SaveLibraryFile;
use App\Files\Download;
use App\Http\Requests\SaveLibraryFileRequest;
use App\Http\Resources\LibraryFileResource;
use App\Models\Journal;
use App\Models\LibraryFile;
use App\Models\Submission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Documents about one submission, e.g. a signed contract. */
final class SubmissionLibraryFileController
{
    public function index(Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return LibraryFileResource::collection($submission->libraryFiles()->orderBy('file_id')->get());
    }

    public function store(SaveLibraryFileRequest $request, Journal $journal, Submission $submission, SaveLibraryFile $save): JsonResponse
    {
        $file = $submission->libraryFiles()->make(['context_id' => $journal->id]);

        return new LibraryFileResource($save->handle($file, $request->changes(), $request->upload()))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Submission $submission, LibraryFile $libraryFile): LibraryFileResource
    {
        return new LibraryFileResource($libraryFile);
    }

    public function update(SaveLibraryFileRequest $request, Journal $journal, Submission $submission, LibraryFile $libraryFile, SaveLibraryFile $save): LibraryFileResource
    {
        return new LibraryFileResource($save->handle($libraryFile, $request->changes(), $request->upload()));
    }

    public function destroy(Journal $journal, Submission $submission, LibraryFile $libraryFile, DeleteLibraryFile $delete): Response
    {
        $delete->handle($libraryFile);

        return response()->noContent();
    }

    public function content(Journal $journal, Submission $submission, LibraryFile $libraryFile, Download $download): StreamedResponse
    {
        return $download->send($libraryFile->path(), $libraryFile->downloadName(), $libraryFile->file_type);
    }
}
