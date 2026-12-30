<?php

namespace Pkp\Core\Enums;

use Carbon\CarbonInterval;

/** Time for a task made from a template, as ISO 8601 duration in edit_task_templates.due_interval. */
enum TaskDueInterval: string
{
    case OneWeek = 'P1W';
    case TwoWeeks = 'P2W';
    case ThreeWeeks = 'P3W';
    case FourWeeks = 'P4W';
    case OneMonth = 'P1M';
    case OneAndAHalfMonths = 'P1M15D';
    case TwoMonths = 'P2M';
    case TwoAndAHalfMonths = 'P2M15D';
    case ThreeMonths = 'P3M';

    public function interval(): CarbonInterval
    {
        return CarbonInterval::make($this->value);
    }
}
