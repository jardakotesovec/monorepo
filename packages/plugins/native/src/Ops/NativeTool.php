<?php

namespace NativeXml\Ops;

use NativeXml\Export\ExportSubmissions;
use NativeXml\NativeTool as SharedTool;
use NativeXml\Ops\Export\PreprintWriter;
use NativeXml\Ops\Import\ImportFile;

/** Preprints. */
final class NativeTool extends SharedTool
{
    public function operations(): array
    {
        return [app(ImportFile::class), new ExportSubmissions('preprints', app(PreprintWriter::class))];
    }
}
