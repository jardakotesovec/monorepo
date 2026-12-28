<?php

namespace App\Counter;

/** The reports of COUNTER, release 5. The short names are those of the standard. */
enum ReportType: string
{
    case Platform = 'pr';
    case PlatformUsage = 'pr_p1';
    case Title = 'tr';
    case JournalUsage = 'tr_j3';
    case Item = 'ir';
    case ArticleRequests = 'ir_a1';

    public function id(): string
    {
        return strtoupper($this->value);
    }

    public function title(): string
    {
        return match ($this) {
            self::Platform => 'Platform Master Report',
            self::PlatformUsage => 'Platform Usage',
            self::Title => 'Title Master Report',
            self::JournalUsage => 'Journal Usage by Access Type',
            self::Item => 'Item Master Report',
            self::ArticleRequests => 'Journal Article Requests',
        };
    }

    public function description(): string
    {
        return __("sushi.reports.$this->value.description");
    }

    /** What is in a row: the platform, the journal or an article. */
    public function level(): self
    {
        return match ($this) {
            self::PlatformUsage => self::Platform,
            self::JournalUsage => self::Title,
            self::ArticleRequests => self::Item,
            default => $this,
        };
    }

    /** @return list<Metric> */
    public function metrics(): array
    {
        return $this === self::PlatformUsage || $this === self::ArticleRequests
            ? [Metric::TotalRequests, Metric::UniqueRequests]
            : Metric::cases();
    }

    /** @return array<string, list<string>|null> parameter => possible values, null for any. For master reports */
    public function filters(): array
    {
        $common = [
            'data_type' => [$this->dataType()],
            'metric_type' => array_column(Metric::cases(), 'value'),
            'access_method' => ['Regular'],
        ];

        return match ($this) {
            self::Platform => $common,
            self::Title => ['yop' => null, 'item_id' => null, 'access_type' => ['OA_Gold', 'Controlled'], 'section_type' => ['Article'], ...$common],
            self::Item => ['yop' => null, 'item_id' => null, 'access_type' => ['OA_Gold', 'Controlled'], ...$common],
            default => [],
        };
    }

    /** @return array<string, list<string>> parameter => possible values. For master reports */
    public function attributes(): array
    {
        return match ($this) {
            self::Platform => ['attributes_to_show' => ['Data_Type', 'Access_Method'], 'granularity' => ['Month', 'Totals']],
            self::Title => ['attributes_to_show' => ['Data_Type', 'Section_Type', 'YOP', 'Access_Type', 'Access_Method'], 'granularity' => ['Month', 'Totals']],
            self::Item => [
                'attributes_to_show' => ['Authors', 'Publication_Date', 'Article_Version', 'Data_Type', 'YOP', 'Access_Type', 'Access_Method'],
                'include_component_details' => ['False'],
                'include_parent_details' => ['False', 'True'],
                'granularity' => ['Month', 'Totals'],
            ],
            default => [],
        };
    }

    /** @return array<string, string> filters that a standard report always has */
    public function fixedFilters(): array
    {
        $metrics = implode('|', array_column($this->metrics(), 'value'));

        return match ($this) {
            self::PlatformUsage => ['Metric_Type' => $metrics, 'Access_Method' => 'Regular'],
            self::JournalUsage => ['Metric_Type' => $metrics, 'Access_Method' => 'Regular', 'Data_Type' => 'Journal'],
            self::ArticleRequests => ['Metric_Type' => $metrics, 'Access_Method' => 'Regular', 'Data_Type' => 'Article', 'Parent_Data_Type' => 'Journal'],
            default => [],
        };
    }

    /** @return array<string, string> attributes that a standard report always has */
    public function fixedAttributes(): array
    {
        return match ($this) {
            self::JournalUsage => ['Attributes_To_Show' => 'Access_Type'],
            self::ArticleRequests => ['Attributes_To_Show' => 'Authors|Publication_Date|Article_Version|Access_Type', 'Include_Parent_Details' => 'True'],
            default => [],
        };
    }

    public function dataType(): string
    {
        return $this->level() === self::Item ? 'Article' : 'Journal';
    }
}
