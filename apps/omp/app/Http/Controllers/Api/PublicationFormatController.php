<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeletePublicationFormat;
use App\Actions\SavePublicationFormat;
use App\Enums\SalesType;
use App\Files\Terms;
use App\Http\Requests\SavePublicationFormatRequest;
use App\Http\Requests\SetFileTermsRequest;
use App\Http\Resources\PublicationFormatResource;
use App\Models\PublicationFormat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;

/** The forms in which a version can be had, e.g. PDF or paperback. */
final class PublicationFormatController
{
    public function index(Press $press, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $formats = $publication->publicationFormats()->with(PublicationFormatResource::relations())->get();

        return PublicationFormatResource::collection($formats->each(fn (PublicationFormat $format) => $this->connect($format, $publication)));
    }

    public function store(SavePublicationFormatRequest $request, Press $press, Submission $submission, Publication $publication, SavePublicationFormat $save): JsonResponse
    {
        return $this->describe($save->handle($publication, new PublicationFormat, $request->changes(), $request->user()), $publication)->response()->setStatusCode(201);
    }

    public function show(Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat): PublicationFormatResource
    {
        return $this->describe($publicationFormat, $publication);
    }

    public function update(SavePublicationFormatRequest $request, Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat, SavePublicationFormat $save): PublicationFormatResource
    {
        return $this->describe($save->handle($publication, $publicationFormat, $request->changes(), $request->user()), $publication);
    }

    /** On which terms readers get one of its files. */
    public function setTerms(SetFileTermsRequest $request, Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat, SubmissionFile $file, MarkPublicationChanged $mark): PublicationFormatResource
    {
        DB::transaction(function () use ($request, $publication, $file, $mark) {
            Terms::set($file, $request->enum('salesType', SalesType::class), $request->validated('price'));
            $mark->handle($publication, $request->user(), isMetadata: false);
        });

        return $this->describe($publicationFormat, $publication);
    }

    /** With its files. */
    public function destroy(Request $request, Press $press, Submission $submission, Publication $publication, PublicationFormat $publicationFormat, DeletePublicationFormat $delete, MarkPublicationChanged $mark): Response
    {
        DB::transaction(function () use ($request, $publication, $publicationFormat, $delete, $mark) {
            $delete->handle($publicationFormat, $request->user());
            $mark->handle($publication, $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }

    private function describe(PublicationFormat $format, Publication $publication): PublicationFormatResource
    {
        return new PublicationFormatResource($this->connect($format->refresh()->load(PublicationFormatResource::relations()), $publication));
    }

    private function connect(PublicationFormat $format, Publication $publication): PublicationFormat
    {
        $format->files->each->setRelation('submission', $publication->submission);

        return $format->setRelation('publication', $publication);
    }
}
