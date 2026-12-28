<?php

namespace Doaj;

use App\Access\JournalPermission;
use App\Extensions\Contracts\ImportExportTool;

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

    public function permission(): JournalPermission
    {
        return JournalPermission::ImportExport;
    }

    public function operations(): array
    {
        return [new ExportArticles];
    }
}
