<?php

namespace Clumsy;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use RuntimeException;

final readonly class ToolWithoutTitle implements ImportExportTool
{
    public function name(): string
    {
        return 'clumsy-title';
    }

    public function title(): string
    {
        throw new RuntimeException('in the title of a tool');
    }

    public function description(): string
    {
        return 'Never there';
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ManageUsers;
    }

    public function operations(): array
    {
        return [];
    }
}
