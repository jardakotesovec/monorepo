<?php

namespace Doaj;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;

final class DoajTool implements ImportExportTool
{
    public function name(): string
    {
        return 'doaj';
    }

    public function title(): string
    {
        return __('plugins.importexport.doaj.displayName');
    }

    public function description(): string
    {
        return __('plugins.importexport.doaj.description');
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ImportExport;
    }

    public function operations(): array
    {
        return [new ExportArticles];
    }
}
