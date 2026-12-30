<?php

namespace Pkp\Core\Counter;

/** One of the reports of COUNTER, release 5: what can be asked for, and which numbers are in it. */
final readonly class ReportType
{
    /** The numbers of works that have no parts: name in the standard => SQL over the numbers of the months. */
    public const array OF_ITEMS = [
        'Total_Item_Investigations' => 'sum(metric_investigations)',
        'Unique_Item_Investigations' => 'sum(metric_investigations_unique)',
        ...self::REQUESTS_OF_ITEMS,
    ];

    public const array REQUESTS_OF_ITEMS = [
        'Total_Item_Requests' => 'sum(metric_requests)',
        'Unique_Item_Requests' => 'sum(metric_requests_unique)',
    ];

    /** Parameter => possible values. */
    public const array GRANULARITY = ['granularity' => ['Month', 'Totals']];

    /** @var array<string, list<string>|null> parameter => possible values, null for any */
    public array $filters;

    /** @var array<string, string> those that the client cannot choose, as the report repeats them */
    public array $fixedFilters;

    /**
     * A report with $filters or $attributes is a master report. The others are standard views of it, in which all is fixed.
     *
     * @param  string  $name  the short name in addresses: tr_j3
     * @param  array<string, string>  $metrics  name in the standard => SQL over the numbers of the months
     * @param  array<string, list<string>|null>  $filters  besides those that each master report has
     * @param  array<string, list<string>>  $attributes  parameter => possible values
     * @param  array<string, string>  $fixedFilters  besides those that each standard view has
     * @param  array<string, string>  $fixedAttributes
     * @param  bool  $isOfContext  the title is the context itself, so that `item_id` is its id and not that of a submission
     */
    public function __construct(
        public string $name,
        public string $title,
        public ReportLevel $level,
        public string $dataType,
        public array $metrics,
        array $filters = [],
        public array $attributes = [],
        array $fixedFilters = [],
        public array $fixedAttributes = [],
        public bool $isOfContext = false,
    ) {
        $isMaster = $attributes !== [];

        $this->filters = $isMaster ? [...$filters, 'data_type' => [$dataType], 'metric_type' => array_keys($metrics), 'access_method' => ['Regular']] : [];
        $this->fixedFilters = $isMaster ? [] : ['Metric_Type' => implode('|', array_keys($metrics)), 'Access_Method' => 'Regular', ...$fixedFilters];
    }

    /** @param array<string, string> $metrics */
    public static function platform(string $dataType, array $metrics): self
    {
        return new self('pr', 'Platform Master Report', ReportLevel::Platform, $dataType, $metrics,
            attributes: ['attributes_to_show' => ['Data_Type', 'Access_Method'], ...self::GRANULARITY]);
    }

    /** @param array<string, string> $metrics only requests */
    public static function platformUsage(string $dataType, array $metrics): self
    {
        return new self('pr_p1', 'Platform Usage', ReportLevel::Platform, $dataType, $metrics);
    }

    public function id(): string
    {
        return strtoupper($this->name);
    }

    public function description(): string
    {
        return __("sushi.reports.$this->name.description");
    }
}
