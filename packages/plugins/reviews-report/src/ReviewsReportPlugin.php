<?php

namespace ReviewsReport;

use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Plugins\Plugin;

final class ReviewsReportPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(Report::class, ReviewsReport::class);
    }
}
