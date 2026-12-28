<?php

namespace NativeXml;

use App\Access\JournalPermission;
use App\Extensions\Contracts\ImportExportTool;
use NativeXml\Export\ExportArticles;
use NativeXml\Export\ExportIssues;
use NativeXml\Import\ImportFile;

/** Moves articles and issues between journals, in the format of OJS 3.6. */
final class NativeTool implements ImportExportTool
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

    public function permission(): JournalPermission
    {
        return JournalPermission::ImportExport;
    }

    public function operations(): array
    {
        return [app(ImportFile::class), app(ExportArticles::class), app(ExportIssues::class)];
    }
}
