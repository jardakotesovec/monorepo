<?php

namespace Pkp\Core\Http\Controllers\Api\ImportExport;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\ImportExport\StartToolRun;
use Pkp\Core\Enums\ToolRunStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Files\Download;
use Pkp\Core\Files\MimeType;
use Pkp\Core\Http\Requests\ListToolRunsRequest;
use Pkp\Core\Http\Requests\StartToolRunRequest;
use Pkp\Core\Http\Resources\ToolRunResource;
use Pkp\Core\ImportExport\Tools;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ToolRun;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The imports and exports that the signed-in user has started in the last days. */
final readonly class ToolRunController
{
    /** The latest first. */
    public function index(ListToolRunsRequest $request, Context $context, Tools $tools): AnonymousResourceCollection
    {
        $others = array_filter($tools->all(), fn (ImportExportTool $tool) => $request->user()->cannot('create', [ToolRun::class, $context, $tool]));
        $runs = $context->toolRuns()->with('context')
            ->whereBelongsTo($request->user(), 'user')
            ->whereNotIn('tool', array_map(fn (ImportExportTool $tool) => $tool->name(), $others))
            ->when($request->validated('tool'), fn ($query, string $tool) => $query->where('tool', $tool))
            ->orderByDesc('tool_run_id')
            ->paginate($request->perPage());

        return ToolRunResource::collection($runs);
    }

    /** It has only begun with this. Ask for the run again until its status is "done" or "failed". */
    public function store(StartToolRunRequest $request, Context $context, ImportExportTool $tool, StartToolRun $start): JsonResponse
    {
        $run = $start->handle($context, $request->user(), $tool, $request->operation(), $request->upload(), $request->ids(), $request->chosenOptions());

        return new ToolRunResource($run->refresh()->setRelation('context', $context))->response()->setStatusCode(202);
    }

    public function show(Context $context, ToolRun $toolRun): ToolRunResource
    {
        return new ToolRunResource($toolRun->setRelation('context', $context));
    }

    public function destroy(Context $context, ToolRun $toolRun): Response
    {
        if ($toolRun->status === ToolRunStatus::Running) {
            throw new StateConflict('toolRun.running', __('manager.importExport.error.isRunning'));
        }

        $toolRun->delete();

        return response()->noContent();
    }

    public function file(Context $context, ToolRun $toolRun, Download $download, #[Storage('local')] FilesystemAdapter $disk): StreamedResponse
    {
        abort_unless($toolRun->status === ToolRunStatus::Done && $toolRun->result_name !== null && $disk->exists($toolRun->resultPath()), 404);

        return $download->send($toolRun->resultPath(), $toolRun->result_name, MimeType::fromPath($disk->path($toolRun->resultPath()), $toolRun->result_name));
    }
}
