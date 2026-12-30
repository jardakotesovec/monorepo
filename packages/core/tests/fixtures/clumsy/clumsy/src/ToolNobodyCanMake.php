<?php

namespace Clumsy;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use RuntimeException;

final readonly class ToolNobodyCanMake implements ImportExportTool
{
    public function __construct()
    {
        throw new RuntimeException('while a tool is made');
    }

    public function name(): string
    {
        return 'clumsy';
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
        return [];
    }
}
