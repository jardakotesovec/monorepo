<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\SaveBodyText;
use App\Actions\Publications\SaveEditorGalley;
use App\Http\Requests\Publications\SaveBodyTextRequest;
use App\Http\Requests\Publications\SaveEditorGalleyRequest;
use App\Publications\BodyText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Events\ListingCitationStyles;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Galleys\GalleyResource;

/** The text of an article as it is written in the editor, and the galleys that are made of it. */
final readonly class BodyTextController
{
    public function __construct(private BodyText $bodyText) {}

    /** Pictures are added as dependent files of `fileId`. It is null as long as nothing was saved. */
    public function show(Journal $journal, Submission $submission, Publication $publication): JsonResponse
    {
        $text = $this->bodyText->read($publication);

        return response()->json(['data' => [
            'fileId' => BodyText::fileOf($publication)?->id,
            'documents' => (object) $text['documents'],
            'citationStyle' => $text['citationStyle'],
            'citationStyles' => tap(new ListingCitationStyles($journal), event(...))->styles,
        ]]);
    }

    public function store(SaveBodyTextRequest $request, Journal $journal, Submission $submission, Publication $publication, SaveBodyText $save): JsonResponse
    {
        $save->handle($publication, $request->validated('locale'), $request->document(), $request->validated('citationStyle'), $request->user());

        return $this->show($journal, $submission, $publication);
    }

    /** In all languages, with its pictures. */
    public function destroy(Request $request, Journal $journal, Submission $submission, Publication $publication, DeleteSubmissionFile $delete): Response
    {
        $delete->handle(BodyText::fileOf($publication) ?? abort(404), $request->user());

        return response()->noContent();
    }

    /** The text as the editor shows it, as `html`, or as a PDF that was uploaded before. */
    public function galley(SaveEditorGalleyRequest $request, Journal $journal, Submission $submission, Publication $publication, SaveEditorGalley $save): JsonResponse
    {
        $locale = $request->validated('locale');
        $galley = $request->has('html')
            ? $save->html($publication, $locale, $request->validated('html'), $request->user())
            : $save->pdf($publication, $locale, $request->upload(), $request->user());
        $galley->load(GalleyResource::relations());
        $galley->submissionFile?->setRelation('submission', $submission);

        return new GalleyResource($galley)->response()->setStatusCode(201);
    }
}
