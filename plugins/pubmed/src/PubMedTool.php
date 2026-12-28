<?php

namespace PubMed;

use App\Access\JournalPermission;
use App\Extensions\Contracts\ImportExportTool;

final class PubMedTool implements ImportExportTool
{
    public function name(): string
    {
        return 'pubmed';
    }

    public function title(): string
    {
        return __('plugins.importexport.pubmed.displayName');
    }

    public function description(): string
    {
        return __('plugins.importexport.pubmed.description');
    }

    public function permission(): JournalPermission
    {
        return JournalPermission::ImportExport;
    }

    public function operations(): array
    {
        return [app(ExportArticles::class), app(ExportIssues::class)];
    }
}
