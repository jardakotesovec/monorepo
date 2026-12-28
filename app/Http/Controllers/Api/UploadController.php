<?php

namespace App\Http\Controllers\Api;

use App\Files\Uploads;
use App\Http\Requests\UploadRequest;
use App\Http\Resources\UploadResource;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Files are sent first and named by `uploadId` in the request that uses them. Without that they are deleted after a day. */
final readonly class UploadController
{
    public function __construct(private Uploads $uploads) {}

    /**
     * Send a file (multipart/form-data) before the request that uses it.
     *
     * The answer has the `id` to give as `uploadId`. Unused uploads are deleted
     * after a day.
     */
    public function store(UploadRequest $request): JsonResponse
    {
        return new UploadResource($this->uploads->add($request->file('file'), $request->user()))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, Journal $journal, int $upload): Response
    {
        $this->uploads->delete($this->uploads->find($upload, $request->user()) ?? abort(404));

        return response()->noContent();
    }
}
