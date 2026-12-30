<?php

namespace OnixXml;

use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Plugins\Plugin;

final class OnixPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(ImportExportTool::class, OnixTool::class);
    }
}
