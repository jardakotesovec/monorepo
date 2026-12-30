<?php

namespace UsersXml;

use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Plugins\Plugin;

final class UsersPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(ImportExportTool::class, UsersTool::class);
    }
}
