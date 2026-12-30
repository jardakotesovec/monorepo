<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\LookUpReferences;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Actions\Publications\SaveReferences;
use Pkp\Core\Http\Requests\Publications\ReferenceListRequest;
use Pkp\Core\Http\Requests\Publications\UpdateCitationRequest;
use Pkp\Core\Http\Resources\Publications\CitationResource;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The references of a version. */
final readonly class CitationController
{
    public function __construct(private SaveReferences $save, private MarkPublicationChanged $mark) {}

    /** All of them. Articles have some hundred at most, and a list in pages cannot be sorted. */
    public function index(Context $context, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        return CitationResource::collection($publication->citations()->get());
    }

    /** The whole list as a text. Those that are there already keep what is known about them. */
    public function replace(ReferenceListRequest $request, Context $context, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $this->save->replace($publication, $request->validated('text') ?? '', $request->user());

        return $this->index($context, $submission, $publication);
    }

    /** More of them at the end. `meta.duplicates` are those that were there already. */
    public function append(ReferenceListRequest $request, Context $context, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $duplicates = $this->save->append($publication, $request->validated('text'), $request->user());

        return $this->index($context, $submission, $publication)->additional(['meta' => ['duplicates' => $duplicates]]);
    }

    public function show(Context $context, Submission $submission, Publication $publication, Citation $citation): CitationResource
    {
        return new CitationResource($citation);
    }

    public function update(UpdateCitationRequest $request, Context $context, Submission $submission, Publication $publication, Citation $citation): CitationResource
    {
        DB::transaction(function () use ($request, $publication, $citation) {
            $citation->patch($request->changes())->save();
            $this->mark->handle($publication, $request->user(), isMetadata: false);
        });

        return new CitationResource($citation);
    }

    /** Looks it up again. What was filled in by hand is lost. */
    public function reprocess(Context $context, Submission $submission, Publication $publication, Citation $citation, LookUpReferences $lookUp): CitationResource
    {
        $lookUp->again($publication, collect([$citation]));

        return new CitationResource($citation);
    }

    public function reprocessAll(Context $context, Submission $submission, Publication $publication, LookUpReferences $lookUp): AnonymousResourceCollection
    {
        $lookUp->again($publication, $publication->citations()->get()->toBase());

        return $this->index($context, $submission, $publication);
    }

    public function destroy(Request $request, Context $context, Submission $submission, Publication $publication, Citation $citation): Response
    {
        DB::transaction(function () use ($request, $publication, $citation) {
            $citation->delete();
            $this->mark->handle($publication, $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }
}
