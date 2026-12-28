<?php

namespace NativeXml;

use App\Extensions\Contracts\ImportExportTool;
use App\Plugins\Plugin;

final class NativePlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(ImportExportTool::class, NativeTool::class);
    }
}
