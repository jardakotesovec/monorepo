<?php

namespace App\Http\Controllers\Api\ImportExport;

use App\Extensions\Contracts\ImportExportTool;
use App\Http\Requests\ListToolChoicesRequest;
use App\Http\Resources\ImportExportToolResource;
use App\Http\Resources\ToolChoiceResource;
use App\ImportExport\Choices;
use App\ImportExport\Export;
use App\ImportExport\Tools;
use App\Models\Journal;
use App\Models\ToolRun;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The tools for import and export that the user can work with in the journal. */
final readonly class ToolController
{
    public function __construct(private Tools $tools) {}

    public function index(Request $request, Journal $journal): AnonymousResourceCollection
    {
        return ImportExportToolResource::collection(collect($this->tools->all())
            ->filter(fn (ImportExportTool $tool) => $request->user()->can('create', [ToolRun::class, $journal, $tool]))
            ->values());
    }

    public function show(Journal $journal, ImportExportTool $tool): ImportExportToolResource
    {
        return new ImportExportToolResource($tool);
    }

    /** What an export can be about, to choose from. */
    public function choices(ListToolChoicesRequest $request, Journal $journal, ImportExportTool $tool, string $operation, Choices $choices): AnonymousResourceCollection
    {
        $export = $this->tools->operation($tool, $operation);
        abort_unless($export instanceof Export && $export->selects() !== null, 404);

        return ToolChoiceResource::collection($choices->of(
            $export->selects(), $journal, $request->user(), $request->validated('search'), $request->filters(), $request->perPage(),
        ))->additional(['filters' => $choices->filters($export->selects(), $journal)]);
    }
}
