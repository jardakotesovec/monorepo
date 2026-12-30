<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SaveProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** What the book trade has to know about a publication format, for ONIX. */
final class ProductController
{
    public function show(Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat): ProductResource
    {
        return new ProductResource($publicationFormat->load(ProductResource::relations()));
    }

    public function update(SaveProductRequest $request, Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat, MarkPublicationChanged $mark): ProductResource
    {
        DB::transaction(function () use ($request, $publication, $publicationFormat, $mark) {
            $publicationFormat->update($request->changes());
            $mark->handle($publication, $request->user(), isMetadata: false);
        });

        return $this->show($press, $submission, $publication, $publicationFormat);
    }
}
