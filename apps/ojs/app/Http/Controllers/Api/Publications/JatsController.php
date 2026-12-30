<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\SaveJats;
use App\Http\Requests\Publications\SaveJatsRequest;
use App\Jats\JatsArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Http\Resources\SubmissionFileResource;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\SubmissionFileQuery;

/** The JATS XML of a version. Whether readers can have it is the property jatsPublicVisibility of the publication. */
final class JatsController
{
    /** Null if nothing was uploaded. */
    public function show(Journal $journal, Submission $submission, Publication $publication): SubmissionFileResource|JsonResponse
    {
        $file = SaveJats::fileOf($publication)?->load(SubmissionFileQuery::relations());

        return $file ? new SubmissionFileResource($file) : response()->json(['data' => null]);
    }

    /** What is given out for this version: the file, or without one what is made from the metadata now. */
    public function xml(Journal $journal, Submission $submission, Publication $publication, JatsArticle $jats): Response
    {
        return response($jats->of($publication), headers: [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => JatsArticle::disposition($publication, asUploaded: true),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    public function store(SaveJatsRequest $request, Journal $journal, Submission $submission, Publication $publication, SaveJats $save): SubmissionFileResource|JsonResponse
    {
        $save->handle($publication, $request->upload(), $request->user());

        return $this->show($journal, $submission, $publication);
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, Publication $publication, DeleteSubmissionFile $delete, MarkPublicationChanged $mark): Response
    {
        $file = SaveJats::fileOf($publication) ?? abort(404);

        DB::transaction(function () use ($request, $publication, $file, $delete, $mark) {
            $delete->handle($file, $request->user());
            $mark->handle($publication, $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }
}
