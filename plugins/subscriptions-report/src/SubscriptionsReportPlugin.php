<?php

namespace SubscriptionsReport;

use App\Extensions\Contracts\Report;
use App\Plugins\Plugin;

final class SubscriptionsReportPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(Report::class, SubscriptionsReport::class);
    }
}
