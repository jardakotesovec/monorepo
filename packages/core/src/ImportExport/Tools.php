<?php

namespace Pkp\Core\ImportExport;

use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Extensions\Extensions;

/** The tools that the current context can use. */
final readonly class Tools
{
    public function __construct(private Extensions $extensions) {}

    /** @return list<ImportExportTool> by title */
    public function all(): array
    {
        $tools = $this->extensions->all(ImportExportTool::class);
        usort($tools, fn (ImportExportTool $a, ImportExportTool $b) => strcoll($a->title(), $b->title()));

        return $tools;
    }

    public function find(string $name): ?ImportExportTool
    {
        return array_find($this->all(), fn (ImportExportTool $tool) => $tool->name() === $name);
    }

    public function operation(ImportExportTool $tool, string $name): ?Operation
    {
        return array_find($tool->operations(), fn (Operation $operation) => $operation->name() === $name);
    }
}
