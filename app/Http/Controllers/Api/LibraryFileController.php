<?php

namespace App\Http\Controllers\Api;

use App\Actions\Files\DeleteLibraryFile;
use App\Actions\Files\SaveLibraryFile;
use App\Files\Download;
use App\Http\Requests\SaveLibraryFileRequest;
use App\Http\Resources\LibraryFileResource;
use App\Models\Journal;
use App\Models\LibraryFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Forms, contracts and the like for the whole journal. */
final class LibraryFileController
{
    public function index(Journal $journal): AnonymousResourceCollection
    {
        return LibraryFileResource::collection($journal->libraryFiles()->orderBy('file_id')->get());
    }

    public function store(SaveLibraryFileRequest $request, Journal $journal, SaveLibraryFile $save): JsonResponse
    {
        return new LibraryFileResource($save->handle($journal->libraryFiles()->make(), $request->changes(), $request->upload()))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, LibraryFile $libraryFile): LibraryFileResource
    {
        return new LibraryFileResource($libraryFile);
    }

    public function update(SaveLibraryFileRequest $request, Journal $journal, LibraryFile $libraryFile, SaveLibraryFile $save): LibraryFileResource
    {
        return new LibraryFileResource($save->handle($libraryFile, $request->changes(), $request->upload()));
    }

    public function destroy(Journal $journal, LibraryFile $libraryFile, DeleteLibraryFile $delete): Response
    {
        $delete->handle($libraryFile);

        return response()->noContent();
    }

    public function content(Journal $journal, LibraryFile $libraryFile, Download $download): StreamedResponse
    {
        return $download->send($libraryFile->path(), $libraryFile->downloadName(), $libraryFile->file_type);
    }
}
