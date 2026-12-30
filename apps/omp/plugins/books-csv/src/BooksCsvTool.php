<?php

namespace BooksCsv;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;

/** Brings the books that a press has already published into its catalog, from a table with a line for each. */
final class BooksCsvTool implements ImportExportTool
{
    public function name(): string
    {
        return 'books-csv';
    }

    public function title(): string
    {
        return __('plugins.importexport.csv.displayName');
    }

    public function description(): string
    {
        return __('plugins.importexport.csv.description');
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ImportExport;
    }

    public function operations(): array
    {
        return [app(ImportBooks::class)];
    }
}
