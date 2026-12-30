<?php

namespace NativeXml;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;

/** Moves works with all that belongs to them between contexts, in the format of version 3.6. */
abstract class NativeTool implements ImportExportTool
{
    public function name(): string
    {
        return 'native';
    }

    public function title(): string
    {
        return __('plugins.importexport.native.displayName');
    }

    public function description(): string
    {
        return __('plugins.importexport.native.description');
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ImportExport;
    }
}
