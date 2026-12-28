<?php

namespace UsersXml;

use App\Extensions\Contracts\ImportExportTool;
use App\Plugins\Plugin;

final class UsersPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(ImportExportTool::class, UsersTool::class);
    }
}
