<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\UpdateArticle;
use App\Http\Requests\Publications\UpdateArticleRequest;
use App\Http\Resources\Publications\ArticleVersionResource;
use App\Publications\ContentsOfVersion;
use Illuminate\Http\JsonResponse;
use Pkp\Core\Actions\Publications\CreateVersion;
use Pkp\Core\Actions\Publications\NumberVersion;
use Pkp\Core\Http\Requests\Publications\VersionRequest;
use Pkp\Core\Http\Resources\Publications\PublicationResource;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The versions of an article. The list of them is a part of the submission. */
final class ArticleVersionController
{
    public function show(Journal $context, Submission $submission, Publication $publication): ArticleVersionResource
    {
        return new ArticleVersionResource($publication->load(PublicationResource::relations()));
    }

    public function update(UpdateArticleRequest $request, Journal $context, Submission $submission, Publication $publication, UpdateArticle $update): ArticleVersionResource
    {
        $update->handle($publication, $request->changes(), $request->user());

        return new ArticleVersionResource($publication->fresh(PublicationResource::relations()));
    }

    /** A new version made from this one. */
    public function store(VersionRequest $request, Journal $context, Submission $submission, Publication $publication, CreateVersion $create, ContentsOfVersion $contents): JsonResponse
    {
        $version = $create->handle(
            $publication,
            $request->stage(),
            $request->boolean('isMinor', true),
            $request->user(),
            copy: $contents->copy(...),
            reviewRoundIds: $request->validated('reviewRoundIds'),
        );

        return new ArticleVersionResource($version->fresh(PublicationResource::relations()))->response()->setStatusCode(201);
    }

    /** Say what kind of version this is. It gets the next number of its kind. */
    public function number(VersionRequest $request, Journal $context, Submission $submission, Publication $publication, NumberVersion $number): ArticleVersionResource
    {
        $number->handle($publication, $request->stage(), $request->boolean('isMinor', true), $request->user());

        return new ArticleVersionResource($publication->fresh(PublicationResource::relations()));
    }
}
