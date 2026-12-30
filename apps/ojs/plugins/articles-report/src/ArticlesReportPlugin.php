<?php

namespace ArticlesReport;

use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Plugins\Plugin;

final class ArticlesReportPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(Report::class, ArticlesReport::class);
    }
}
