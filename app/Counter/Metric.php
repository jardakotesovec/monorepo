<?php

namespace App\Counter;

enum Metric: string
{
    case TotalInvestigations = 'Total_Item_Investigations';
    case UniqueInvestigations = 'Unique_Item_Investigations';
    case TotalRequests = 'Total_Item_Requests';
    case UniqueRequests = 'Unique_Item_Requests';

    public function column(): string
    {
        return match ($this) {
            self::TotalInvestigations => 'metric_investigations',
            self::UniqueInvestigations => 'metric_investigations_unique',
            self::TotalRequests => 'metric_requests',
            self::UniqueRequests => 'metric_requests_unique',
        };
    }
}
