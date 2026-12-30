<?php

namespace NativeXml\Ojs;

use NativeXml\Export\ExportSubmissions;
use NativeXml\NativeTool as SharedTool;
use NativeXml\Ojs\Export\ArticleWriter;
use NativeXml\Ojs\Export\ExportIssues;
use NativeXml\Ojs\Import\ImportFile;

/** Articles and issues. */
final class NativeTool extends SharedTool
{
    public function operations(): array
    {
        return [app(ImportFile::class), new ExportSubmissions('articles', app(ArticleWriter::class)), app(ExportIssues::class)];
    }
}
