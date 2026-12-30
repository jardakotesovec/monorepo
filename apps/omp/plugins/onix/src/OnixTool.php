<?php

namespace OnixXml;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;

/** Tells the book trade about the books of a press, in the format that it uses all over the world. */
final class OnixTool implements ImportExportTool
{
    public function name(): string
    {
        return 'onix';
    }

    public function title(): string
    {
        return __('plugins.importexport.onix30.displayName');
    }

    public function description(): string
    {
        return __('plugins.importexport.onix30.description');
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ImportExport;
    }

    public function operations(): array
    {
        return [app(ExportBooks::class)];
    }
}
