<?php

namespace MonographReport;

use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Plugins\Plugin;

final class MonographReportPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(Report::class, MonographReport::class);
    }
}
