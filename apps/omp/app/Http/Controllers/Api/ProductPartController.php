<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SaveProductPartRequest;
use App\Http\Resources\ProductPartResource;
use App\Models\PublicationFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The entries of the four lists of a product: identification codes, publication dates, sales rights and markets. */
final readonly class ProductPartController
{
    public function __construct(private MarkPublicationChanged $mark) {}

    public function store(SaveProductPartRequest $request, Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat, string $part): JsonResponse
    {
        return new ProductPartResource($this->change($publication, $request, fn () => $publicationFormat->$part()->create($request->changes())))
            ->response()->setStatusCode(201);
    }

    public function update(SaveProductPartRequest $request, Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat, string $part, int $entry): ProductPartResource
    {
        $this->change($publication, $request, fn () => $request->entry()->update($request->changes()));

        return new ProductPartResource($request->entry());
    }

    public function destroy(Request $request, Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat, string $part, int $entry): Response
    {
        $stored = $publicationFormat->$part()->findOrFail($entry);
        $this->change($publication, $request, fn () => $stored->delete());

        return response()->noContent();
    }

    private function change(Publication $publication, Request $request, callable $change): mixed
    {
        return DB::transaction(function () use ($publication, $request, $change) {
            $result = $change();
            $this->mark->handle($publication, $request->user(), isMetadata: false);

            return $result;
        });
    }
}
