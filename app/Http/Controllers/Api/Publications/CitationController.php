<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\LookUpReferences;
use App\Actions\Publications\MarkPublicationChanged;
use App\Actions\Publications\SaveReferences;
use App\Http\Requests\Publications\ReferenceListRequest;
use App\Http\Requests\Publications\UpdateCitationRequest;
use App\Http\Resources\Publications\CitationResource;
use App\Models\Citation;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The references of a version. */
final readonly class CitationController
{
    public function __construct(private SaveReferences $save, private MarkPublicationChanged $mark) {}

    /** All of them. Articles have some hundred at most, and a list in pages cannot be sorted. */
    public function index(Journal $journal, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        return CitationResource::collection($publication->citations()->get());
    }

    /** The whole list as a text. Those that are there already keep what is known about them. */
    public function replace(ReferenceListRequest $request, Journal $journal, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $this->save->replace($publication, $request->validated('text') ?? '', $request->user());

        return $this->index($journal, $submission, $publication);
    }

    /** More of them at the end. `meta.duplicates` are those that were there already. */
    public function append(ReferenceListRequest $request, Journal $journal, Submission $submission, Publication $publication): AnonymousResourceCollection
    {
        $duplicates = $this->save->append($publication, $request->validated('text'), $request->user());

        return $this->index($journal, $submission, $publication)->additional(['meta' => ['duplicates' => $duplicates]]);
    }

    public function show(Journal $journal, Submission $submission, Publication $publication, Citation $citation): CitationResource
    {
        return new CitationResource($citation);
    }

    public function update(UpdateCitationRequest $request, Journal $journal, Submission $submission, Publication $publication, Citation $citation): CitationResource
    {
        DB::transaction(function () use ($request, $publication, $citation) {
            $citation->patch($request->changes())->save();
            $this->mark->handle($publication, $request->user(), isMetadata: false);
        });

        return new CitationResource($citation);
    }

    /** Looks it up again. What was filled in by hand is lost. */
    public function reprocess(Journal $journal, Submission $submission, Publication $publication, Citation $citation, LookUpReferences $lookUp): CitationResource
    {
        $lookUp->again($publication, collect([$citation]));

        return new CitationResource($citation);
    }

    public function reprocessAll(Journal $journal, Submission $submission, Publication $publication, LookUpReferences $lookUp): AnonymousResourceCollection
    {
        $lookUp->again($publication, $publication->citations()->get()->toBase());

        return $this->index($journal, $submission, $publication);
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, Publication $publication, Citation $citation): Response
    {
        DB::transaction(function () use ($request, $publication, $citation) {
            $citation->delete();
            $this->mark->handle($publication, $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }
}
