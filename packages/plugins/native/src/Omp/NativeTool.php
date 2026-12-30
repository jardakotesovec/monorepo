<?php

namespace NativeXml\Omp;

use NativeXml\NativeTool as SharedTool;
use NativeXml\Omp\Export\ExportMonographs;
use NativeXml\Omp\Import\ImportFile;

/** Books, which the format calls monographs. */
final class NativeTool extends SharedTool
{
    public function operations(): array
    {
        return [app(ImportFile::class), app(ExportMonographs::class)];
    }
}
