<?php

namespace Pkp\Core\Http\Controllers\Api\ImportExport;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Http\Requests\ListToolChoicesRequest;
use Pkp\Core\Http\Resources\ImportExportToolResource;
use Pkp\Core\Http\Resources\ToolChoiceResource;
use Pkp\Core\ImportExport\Choices;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\ImportExport\Tools;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Website\OptionalParts;

/** The tools for import and export that the user can work with. */
final readonly class ToolController
{
    public function __construct(private Tools $tools, private OptionalParts $parts) {}

    /** By title. A tool that cannot be described, such as one of a plugin with a mistake, is left out. */
    public function index(Request $request, Context $context): AnonymousResourceCollection
    {
        return ImportExportToolResource::collection(collect($this->tools->all())
            ->filter(fn (ImportExportTool $tool) => $this->parts->attempt(fn () => $request->user()->can('create', [ToolRun::class, $context, $tool])
                && new ImportExportToolResource($tool)->resolve($request) !== []))
            ->sort(fn (ImportExportTool $a, ImportExportTool $b) => strcoll($a->title(), $b->title()))
            ->values());
    }

    public function show(Context $context, ImportExportTool $tool): ImportExportToolResource
    {
        return new ImportExportToolResource($tool);
    }

    /** What an export can be about, to choose from. */
    public function choices(ListToolChoicesRequest $request, Context $context, ImportExportTool $tool, string $operation): AnonymousResourceCollection
    {
        $export = $this->tools->operation($tool, $operation);
        $selection = $export instanceof Export ? $export->selects() : null;
        abort_if($selection === null, 404);
        $choices = $this->choicesOf($selection);

        return ToolChoiceResource::collection($choices->page(
            $selection, $context, $request->user(), $request->validated('search'), $request->filters(), $request->perPage(),
        ))->additional(['filters' => $choices->filters($selection, $context)]);
    }

    /** A method, as the description of the API takes the type from here: without it the list would not be described as paged. */
    private function choicesOf(Selection $selection): Choices
    {
        return app($selection->choices());
    }
}
