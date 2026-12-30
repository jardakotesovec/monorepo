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
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Forms, contracts and the like for the whole context. */
final class LibraryFileController
{
    public function index(Context $context): AnonymousResourceCollection
    {
        return LibraryFileResource::collection($context->libraryFiles()->orderBy('file_id')->get());
    }

    public function store(SaveLibraryFileRequest $request, Context $context, SaveLibraryFile $save): JsonResponse
    {
        return new LibraryFileResource($save->handle($context->libraryFiles()->make(), $request->changes(), $request->upload()))->response()->setStatusCode(201);
    }

    public function show(Context $context, LibraryFile $libraryFile): LibraryFileResource
    {
        return new LibraryFileResource($libraryFile);
    }

    public function update(SaveLibraryFileRequest $request, Context $context, LibraryFile $libraryFile, SaveLibraryFile $save): LibraryFileResource
    {
        return new LibraryFileResource($save->handle($libraryFile, $request->changes(), $request->upload()));
    }

    public function destroy(Context $context, LibraryFile $libraryFile, DeleteLibraryFile $delete): Response
    {
        $delete->handle($libraryFile);

        return response()->noContent();
    }

    public function content(Context $context, LibraryFile $libraryFile, Download $download): StreamedResponse
    {
        return $download->send($libraryFile->path(), $libraryFile->downloadName(), $libraryFile->file_type);
    }
}
