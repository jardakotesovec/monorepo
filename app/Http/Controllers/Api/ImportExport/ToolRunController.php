<?php

namespace App\Http\Controllers\Api\ImportExport;

use App\Actions\ImportExport\StartToolRun;
use App\Enums\ToolRunStatus;
use App\Exceptions\StateConflict;
use App\Extensions\Contracts\ImportExportTool;
use App\Files\Download;
use App\Files\MimeType;
use App\Http\Requests\ListToolRunsRequest;
use App\Http\Requests\StartToolRunRequest;
use App\Http\Resources\ToolRunResource;
use App\ImportExport\Tools;
use App\Models\Journal;
use App\Models\ToolRun;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The imports and exports that the signed-in user has started in the journal in the last days. */
final readonly class ToolRunController
{
    /** The latest first. */
    public function index(ListToolRunsRequest $request, Journal $journal, Tools $tools): AnonymousResourceCollection
    {
        $others = array_filter($tools->all(), fn (ImportExportTool $tool) => $request->user()->cannot('create', [ToolRun::class, $journal, $tool]));
        $runs = $journal->toolRuns()->with('journal')
            ->whereBelongsTo($request->user(), 'user')
            ->whereNotIn('tool', array_map(fn (ImportExportTool $tool) => $tool->name(), $others))
            ->when($request->validated('tool'), fn ($query, string $tool) => $query->where('tool', $tool))
            ->orderByDesc('tool_run_id')
            ->paginate($request->perPage());

        return ToolRunResource::collection($runs);
    }

    /** It has only begun with this. Ask for the run again until its status is "done" or "failed". */
    public function store(StartToolRunRequest $request, Journal $journal, ImportExportTool $tool, StartToolRun $start): JsonResponse
    {
        $run = $start->handle($journal, $request->user(), $tool, $request->operation(), $request->upload(), $request->ids(), $request->chosenOptions());

        return new ToolRunResource($run->refresh()->setRelation('journal', $journal))->response()->setStatusCode(202);
    }

    public function show(Journal $journal, ToolRun $toolRun): ToolRunResource
    {
        return new ToolRunResource($toolRun->setRelation('journal', $journal));
    }

    public function destroy(Journal $journal, ToolRun $toolRun): Response
    {
        if ($toolRun->status === ToolRunStatus::Running) {
            throw new StateConflict('toolRun.running', __('manager.importExport.error.isRunning'));
        }

        $toolRun->delete();

        return response()->noContent();
    }

    public function file(Journal $journal, ToolRun $toolRun, Download $download, #[Storage('local')] FilesystemAdapter $disk): StreamedResponse
    {
        abort_unless($toolRun->status === ToolRunStatus::Done && $toolRun->result_name !== null && $disk->exists($toolRun->resultPath()), 404);

        return $download->send($toolRun->resultPath(), $toolRun->result_name, MimeType::fromPath($disk->path($toolRun->resultPath()), $toolRun->result_name));
    }
}
