<?php

namespace ArticlesReport;

use App\Extensions\Contracts\Report;
use App\Plugins\Plugin;

final class ArticlesReportPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(Report::class, ArticlesReport::class);
    }
}
