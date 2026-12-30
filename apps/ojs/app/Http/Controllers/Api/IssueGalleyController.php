<?php

namespace App\Http\Controllers\Api;

use App\Actions\Issues\DeleteIssueFile;
use App\Actions\Issues\SaveIssueGalley;
use App\Http\Requests\SaveIssueGalleyRequest;
use App\Http\Resources\IssueGalleyResource;
use App\Models\Issue;
use App\Models\IssueGalley;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Files\Download;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Models\Context as Journal;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Files with a whole issue. */
final class IssueGalleyController
{
    public function index(Journal $journal, Issue $issue): AnonymousResourceCollection
    {
        return IssueGalleyResource::collection($issue->galleys()->with('file')->orderBy('galley_id')->get());
    }

    public function store(SaveIssueGalleyRequest $request, Journal $journal, Issue $issue, SaveIssueGalley $save): JsonResponse
    {
        $galley = $issue->galleys()->make(['seq' => 1 + (int) $issue->galleys()->max('seq')])->setRelation('issue', $issue);

        return new IssueGalleyResource($save->handle($galley, $request->changes(), $request->upload()))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Issue $issue, IssueGalley $galley): IssueGalleyResource
    {
        return new IssueGalleyResource($galley->load('file'));
    }

    public function update(SaveIssueGalleyRequest $request, Journal $journal, Issue $issue, IssueGalley $galley, SaveIssueGalley $save): IssueGalleyResource
    {
        return new IssueGalleyResource($save->handle($galley->load('file')->setRelation('issue', $issue), $request->changes(), $request->upload()));
    }

    public function destroy(Journal $journal, Issue $issue, IssueGalley $galley, DeleteIssueFile $deleteFile): Response
    {
        DB::transaction(function () use ($issue, $galley, $deleteFile) {
            $galley->delete();

            if ($file = $galley->file) {
                $deleteFile->handle($file->setRelation('issue', $issue));
            }
        });

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Journal $journal, Issue $issue, SaveOrder $save): Response
    {
        $save->handle($issue->galleys()->orderBy('galley_id'), $request->ids());

        return response()->noContent();
    }

    public function content(Journal $journal, Issue $issue, IssueGalley $galley, Download $download): StreamedResponse
    {
        $file = $galley->file()->firstOrFail()->setRelation('issue', $issue);

        return $download->send($file->path(), $file->original_file_name, $file->file_type, inline: true);
    }
}
