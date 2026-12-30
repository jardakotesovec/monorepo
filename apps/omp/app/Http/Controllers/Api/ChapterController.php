<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteChapter;
use App\Actions\SaveChapter;
use App\Http\Requests\SaveChapterRequest;
use App\Http\Resources\ChapterResource;
use App\Models\Chapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The chapters of a version of a book, in their order. Each can have authors, files, a page and a DOI of its own. */
final class ChapterController
{
    public function index(Press $press, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        return ChapterResource::collection($publication->chapters()->with('authors', 'doi')->get()->each->setRelation('publication', $publication));
    }

    public function store(SaveChapterRequest $request, Press $press, Submission $submission, Publication $publication, SaveChapter $save): JsonResponse
    {
        return new ChapterResource($save->handle($publication, new Chapter, $request->changes(), $request->user()))->response()->setStatusCode(201);
    }

    public function show(Press $press, Submission $submission, Publication $publication, Chapter $chapter): ChapterResource
    {
        return new ChapterResource($chapter->setRelation('publication', $publication));
    }

    public function update(SaveChapterRequest $request, Press $press, Submission $submission, Publication $publication, Chapter $chapter, SaveChapter $save): ChapterResource
    {
        return new ChapterResource($save->handle($publication, $chapter, $request->changes(), $request->user()));
    }

    public function destroy(Request $request, Press $press, Submission $submission, Publication $publication, Chapter $chapter, DeleteChapter $delete): Response
    {
        $delete->handle($chapter->setRelation('publication', $publication), $request->user());

        return response()->noContent();
    }
}
