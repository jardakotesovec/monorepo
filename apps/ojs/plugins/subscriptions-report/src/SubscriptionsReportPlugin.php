<?php

namespace SubscriptionsReport;

use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Plugins\Plugin;

final class SubscriptionsReportPlugin extends Plugin
{
    public function boot(): void
    {
        $this->extend(Report::class, SubscriptionsReport::class);
    }
}
