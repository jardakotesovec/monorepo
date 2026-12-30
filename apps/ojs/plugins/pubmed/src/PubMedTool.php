<?php

namespace PubMed;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;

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

    public function permission(): ContextPermission
    {
        return ContextPermission::ImportExport;
    }

    public function operations(): array
    {
        return [app(ExportArticles::class), app(ExportIssues::class)];
    }
}
