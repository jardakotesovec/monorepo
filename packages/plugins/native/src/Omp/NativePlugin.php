<?php

namespace NativeXml\Omp;

use NativeXml\PluginFields;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Plugins\Plugin;

final class NativePlugin extends Plugin
{
    public function boot(): void
    {
        $this->app->when(PluginFields::class)->needs('$further')->give(MonographFormat::FURTHER_FIELDS);
        $this->extend(ImportExportTool::class, NativeTool::class);
    }
}
