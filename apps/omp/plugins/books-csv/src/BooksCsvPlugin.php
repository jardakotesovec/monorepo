<?php

namespace BooksCsv;

use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Plugins\Plugin;

final class BooksCsvPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(ImportExportTool::class, BooksCsvTool::class);
    }
}
