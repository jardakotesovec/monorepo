<?php

namespace ReviewsReport;

use App\Extensions\Contracts\Report;
use App\Plugins\Plugin;

final class ReviewsReportPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(Report::class, ReviewsReport::class);
    }
}
