<?php

namespace Clumsy;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use RuntimeException;

final readonly class ToolWithoutOperations implements ImportExportTool
{
    public function name(): string
    {
        return 'clumsy-operations';
    }

    public function title(): string
    {
        return 'Never there';
    }

    public function description(): string
    {
        return 'Never there';
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ImportExport;
    }

    public function operations(): array
    {
        throw new RuntimeException('in the operations of a tool');
    }
}
