<?php

namespace Pkp\Core\Counter;

use Carbon\CarbonImmutable;
use Generator;
use Iterator;
use NoRewindIterator;

/** A report as the standard wants it, for programs (JSON) or for people (a table). Its rows are read while it is written, so only once. */
final readonly class Report
{
    /** The identifiers that a table has a column for, by their names in JSON. */
    private const array IDS = ['DOI' => 'DOI', 'Proprietary' => 'Proprietary_ID', 'ISBN' => 'ISBN', 'Print_ISSN' => 'Print_ISSN', 'Online_ISSN' => 'Online_ISSN', 'URI' => 'URI'];

    /** @var Iterator<int, ReportRow> */
    private Iterator $rows;

    public function __construct(private CounterReports $reports, private ReportRequest $request)
    {
        $rows = $request->period === null || $request->metrics() === [] ? collect() : $reports->rows($request)
            ->filter(fn (ReportRow $row) => array_any($request->metrics(), fn (string $metric) => $row->total($metric) > 0));
        $this->rows = new NoRewindIterator($rows->getIterator());

        // The first row is enough to know it, and the header comes before the rows.
        if (! $this->rows->valid()) {
            $request->warn(3030, 'No Usage Available for Requested Dates', 'sushi.exception.3030', [
                'beginDate' => $request->filters['Begin_Date'], 'endDate' => $request->filters['End_Date'],
            ], 'Error');
        }
    }

    /** @return array{Report_Header: array<string, mixed>, Report_Items: Generator<int, array<string, mixed>>} */
    public function toArray(): array
    {
        $request = $this->request;
        $pairs = fn (array $values) => array_map(fn (string $name, string $value) => ['Name' => $name, 'Value' => $value], array_keys($values), $values);

        return [
            'Report_Header' => array_filter([
                'Created' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
                'Created_By' => $request->platform->name,
                'Customer_ID' => (string) ($request->customer->id ?? 0),
                'Report_ID' => $request->type->id(),
                'Release' => '5',
                'Report_Name' => $request->type->title,
                'Institution_Name' => $request->platform->nameOf($request->customer),
                'Institution_ID' => $request->platform->idsOf($request->customer),
                'Report_Filters' => $pairs($request->filters),
                'Report_Attributes' => $pairs($request->attributes),
                'Exceptions' => array_map(fn (CounterException $warning) => $warning->toArray(), $request->warnings),
            ], fn (mixed $value) => $value !== []),
            'Report_Items' => $this->items(),
        ];
    }

    /** @return Generator<int, list<string|int>> the rows of a table */
    public function toTable(): Generator
    {
        $request = $this->request;
        $filters = array_diff_key($request->filters, array_flip(['Metric_Type', 'Begin_Date', 'End_Date']));
        $attributes = $request->attributes;

        if (isset($attributes['granularity'])) {
            $attributes['Exclude_Monthly_Details'] = $request->byMonth() ? 'False' : 'True';
            unset($attributes['granularity']);
        }

        $join = fn (array $values) => implode(';', array_map(fn (string $name, string $value) => "$name=$value", array_keys($values), $values));
        $months = $request->byMonth() && $request->period ? $this->months() : [];

        yield from [
            ['Report_Name', $request->type->title],
            ['Report_ID', $request->type->id()],
            ['Release', '5'],
            ['Institution_Name', $request->platform->nameOf($request->customer)],
            ['Institution_ID', implode(';', array_map(
                fn (array $id) => $id['Type'] === 'Proprietary' ? $id['Value'] : "{$id['Type']}:{$id['Value']}",
                $request->platform->idsOf($request->customer),
            ))],
            ['Metric_Types', str_replace('|', ';', $request->filters['Metric_Type'] ?? '')],
            ['Report_Filters', $join($filters)],
            ['Report_Attributes', $join($attributes)],
            ['Exceptions', implode(';', $request->warnings)],
            ['Reporting_Period', "Begin_Date={$request->filters['Begin_Date']};End_Date={$request->filters['End_Date']}"],
            ['Created', now()->utc()->format('Y-m-d\TH:i:s\Z')],
            ['Created_By', $request->platform->name],
            [''],
            [...array_keys($this->columns([])), 'Metric_Type', 'Reporting_Period_Total', ...array_keys($months)],
        ];

        foreach ($this->rows as $row) {
            $columns = array_values($this->columns($this->describe($row)));

            foreach ($request->metrics() as $metric) {
                if ($row->total($metric) > 0) {
                    yield [...$columns, $metric, $row->total($metric), ...array_map(fn (string $month) => $row->inMonth($metric, $month), array_values($months))];
                }
            }
        }
    }

    /**
     * @return Generator<int, array<string, mixed>>
     *
     * @scramble-return list<array{Performance: list<array{Period: array{Begin_Date: string, End_Date: string}, Instance: list<array{Metric_Type: string, Count: int}>}>}>
     */
    private function items(): Generator
    {
        foreach ($this->rows as $row) {
            yield [...$this->describe($row), 'Performance' => $this->performance($row)];
        }
    }

    /** @return array<string, mixed> */
    private function describe(ReportRow $row): array
    {
        return [...$this->reports->describe($row, $this->request), ...array_filter([
            'Data_Type' => $this->request->type->dataType,
            'Section_Type' => $row->sectionType,
            'YOP' => $row->year,
            'Access_Type' => $row->accessType,
            'Access_Method' => 'Regular',
        ], fn (?string $value, string $name) => $value !== null && $this->request->shows($name), ARRAY_FILTER_USE_BOTH)];
    }

    /**
     * The same as describe() for a table, in which every row has all columns.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, string> by the name of the column
     */
    private function columns(array $item): array
    {
        $request = $this->request;
        $shown = fn (string $name, ?string $value) => $request->shows($name) ? [$name => (string) $value] : [];
        $ids = function (string $prefix, array $item): array {
            $values = array_column($item['Item_ID'] ?? [], 'Value', 'Type');

            return array_combine(array_map(fn (string $name) => $prefix.$name, self::IDS), array_map(fn (string $type) => (string) ($values[$type] ?? ''), array_keys(self::IDS)));
        };
        $parent = $item['Item_Parent'] ?? [];
        $isItem = $request->type->level === ReportLevel::Item;

        return [
            ...($request->type->level === ReportLevel::Platform ? ['Platform' => $item['Platform'] ?? ''] : [
                $isItem ? 'Item' : 'Title' => $item['Title'] ?? '',
                'Publisher' => $item['Publisher'] ?? '',
                'Publisher ID' => '',
                'Platform' => $item['Platform'] ?? '',
                ...$shown('Authors', implode('; ', array_map(
                    fn (array $author) => $author['Name'].(isset($author['Identifier']) ? " (ORCID:{$author['Identifier']})" : ''),
                    $item['Item_Contributors'] ?? [],
                ))),
                ...$shown('Publication_Date', $item['Item_Dates'][0]['Value'] ?? null),
                ...$shown('Article_Version', $item['Item_Attributes'][0]['Value'] ?? null),
                ...$ids('', $item),
                ...($request->withParents() ? [
                    'Parent_Title' => $parent['Item_Name'] ?? '', 'Parent_Authors' => '', 'Parent_Publication_Date' => '', 'Parent_Article_Version' => '', 'Parent_Data_Type' => $parent['Data_Type'] ?? '',
                    ...$ids('Parent_', $parent),
                ] : []),
            ]),
            ...array_merge(...array_map(fn (string $name) => $shown($name, $item[$name] ?? null), ['Data_Type', 'Section_Type', 'YOP', 'Access_Type', 'Access_Method'])),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function performance(ReportRow $row): array
    {
        $performance = [];

        foreach (array_keys($row->numbers) as $month) {
            $isTotal = $month === CounterNumbers::TOTAL;
            $first = $isTotal ? $this->request->period->from : CarbonImmutable::createFromFormat('!Ym', (string) $month);
            $last = $isTotal ? $this->request->period->to : $first->endOfMonth();
            $instances = [];

            foreach ($this->request->metrics() as $metric) {
                if (($count = $row->inMonth($metric, (string) $month)) > 0) {
                    $instances[] = ['Metric_Type' => $metric, 'Count' => $count];
                }
            }

            if ($instances !== []) {
                $performance[] = ['Period' => ['Begin_Date' => $first->toDateString(), 'End_Date' => $last->toDateString()], 'Instance' => $instances];
            }
        }

        return $performance;
    }

    /** @return array<string, string> name of the column => YYYYMM */
    private function months(): array
    {
        $months = [];

        for ($month = $this->request->period->from; $month <= $this->request->period->to; $month = $month->addMonth()) {
            $months[$month->format('M-Y')] = $month->format('Ym');
        }

        return $months;
    }
}
