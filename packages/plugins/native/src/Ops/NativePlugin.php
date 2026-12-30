<?php

namespace NativeXml\Ops;

use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Plugins\Plugin;

final class NativePlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(ImportExportTool::class, NativeTool::class);
    }
}
