<?php

namespace App\Counter;

use App\Enums\PublicationAccess;
use App\Enums\PublicationStatus;
use App\Enums\PublishingMode;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Support\Html;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Gathers the numbers of a report and writes them as the standard wants it, for programs (JSON) and for people (a table). */
final class Report
{
    private const string TOTAL = 'total';

    /** The standard writes this for things without a year. */
    private const string YEAR_UNKNOWN = '0001';

    private readonly Journal $journal;

    /** @var list<ReportRow> */
    private readonly array $rows;

    public function __construct(private readonly ReportRequest $request)
    {
        $this->journal = $request->platform->journal;
        $this->rows = $this->gather();

        if ($this->rows === []) {
            $request->warn(3030, 'No Usage Available for Requested Dates', 'sushi.exception.3030', [
                'beginDate' => $request->filters['Begin_Date'], 'endDate' => $request->filters['End_Date'],
            ], 'Error');
        }
    }

    /** @return array{Report_Header: array<string, mixed>, Report_Items: list<array<string, mixed>>} */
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
                'Report_Name' => $request->type->title(),
                'Institution_Name' => $request->platform->nameOf($request->customer),
                'Institution_ID' => $request->platform->idsOf($request->customer),
                'Report_Filters' => $pairs($request->filters),
                'Report_Attributes' => $pairs($request->attributes),
                'Exceptions' => array_map(fn (CounterException $warning) => $warning->toArray(), $request->warnings),
            ], fn (mixed $value) => $value !== []),
            'Report_Items' => array_map(fn (ReportRow $row) => [
                ...$this->describe($row),
                'Performance' => $this->performance($row),
            ], $this->rows),
        ];
    }

    /** @return list<list<string|int>> the rows of a table */
    public function toTable(): array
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
        $table = [];

        foreach ($this->rows as $row) {
            foreach ($request->metrics() as $metric) {
                if ($row->total($metric) > 0) {
                    $table[] = [
                        ...$this->columns($row),
                        'Metric_Type' => $metric->value,
                        'Reporting_Period_Total' => $row->total($metric),
                        ...array_map(fn (string $month) => $row->inMonth($metric, $month), $months),
                    ];
                }
            }
        }

        $names = [...array_keys($this->columns($this->rows[0] ?? new ReportRow)), 'Metric_Type', 'Reporting_Period_Total', ...array_keys($months)];

        return [
            ['Report_Name', $request->type->title()],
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
            $names,
            ...array_map(array_values(...), $table),
        ];
    }

    /** @return list<ReportRow> */
    private function gather(): array
    {
        if ($this->request->period === null || $this->request->metrics() === []) {
            return [];
        }

        $byArticle = $this->request->type->level() === ReportType::Item;
        $needsArticles = $byArticle || array_any(['YOP', 'Access_Type'], fn (string $name) => $this->request->shows($name) || isset($this->request->filters[$name]));
        $numbers = $this->numbers($needsArticles);
        $articles = $needsArticles ? $this->articles($numbers->pluck('submission_id')->unique()->values(), $byArticle) : [];
        $rows = [];

        foreach ($numbers as $number) {
            $row = new ReportRow;

            if ($needsArticles) {
                $article = $articles[$number->submission_id] ?? null;

                // It is no longer published, so it has no title that could be told.
                if ($article === null || ! $this->request->allowsYear($article->year) || ! $this->request->allows('Access_Type', $article->accessType)) {
                    continue;
                }

                $row = $byArticle ? $article : new ReportRow(
                    year: $this->request->shows('YOP') ? $article->year : null,
                    accessType: $this->request->shows('Access_Type') ? $article->accessType : null,
                );
            }

            $key = $byArticle ? "$row->submissionId" : "$row->year $row->accessType";
            ($rows[$key] ??= $row)->add((string) ($number->month ?? self::TOTAL), $number);
        }

        if (! $byArticle) {
            ksort($rows);
        }

        return array_values(array_filter($rows, fn (ReportRow $row) => array_any($this->request->metrics(), fn (Metric $metric) => $row->total($metric) > 0)));
    }

    /** @return Collection<int, \stdClass> */
    private function numbers(bool $byArticle): Collection
    {
        $customer = $this->request->customer;
        $itemId = $this->request->filters['Item_Id'] ?? null;

        // In the title report the item is the journal.
        if ($itemId !== null && $this->request->type->level() === ReportType::Title && (int) $itemId !== $this->journal->id) {
            return collect();
        }

        $by = [...($byArticle ? ['submission_id'] : []), ...($this->request->byMonth() ? ['month'] : [])];
        $query = DB::table($customer ? 'metrics_counter_submission_institution_monthly' : 'metrics_counter_submission_monthly')
            ->where('context_id', $this->journal->id)
            ->when($customer, fn ($query) => $query->where('institution_id', $customer->id))
            ->when($itemId !== null && $this->request->type->level() === ReportType::Item, fn ($query) => $query->where('submission_id', (int) $itemId))
            ->whereBetween('month', [(int) $this->request->period->from->format('Ym'), (int) $this->request->period->to->format('Ym')])
            ->select($by);

        foreach (Metric::cases() as $metric) {
            $query->selectRaw("sum({$metric->column()}) as {$metric->column()}");
        }

        foreach ($by as $column) {
            $query->groupBy($column)->orderBy($column);
        }

        return $query->get()->filter(fn (object $row) => $row->metric_investigations !== null)->values();
    }

    /**
     * @param  Collection<int, int>  $submissionIds
     * @return array<int, ReportRow>
     */
    private function articles(Collection $submissionIds, bool $withDetails): array
    {
        $articles = [];

        foreach ($submissionIds->chunk(500) as $ids) {
            $dates = Publication::query()->toBase()->whereIn('submission_id', $ids)->where('status', PublicationStatus::Published)
                ->groupBy('submission_id')->selectRaw('submission_id, min(date_published) as first')->pluck('first', 'submission_id');

            $submissions = Submission::query()->whereIn('submission_id', $ids)
                ->whereRelation('currentPublication', 'status', PublicationStatus::Published)
                ->with(['currentPublication.issue', ...($withDetails ? ['currentPublication.doi', 'currentPublication.contributors'] : [])])
                ->get();

            foreach ($submissions as $submission) {
                $date = isset($dates[$submission->id]) ? substr($dates[$submission->id], 0, 10) : null;
                $publication = $submission->currentPublication;
                $isOpen = $this->journal->publishing_mode === PublishingMode::OpenAccess
                    || $publication->access_status === PublicationAccess::Open || $publication->issue?->isOpenAccess();
                $articles[$submission->id] = new ReportRow($submission->id, $publication, $date, $date ? substr($date, 0, 4) : self::YEAR_UNKNOWN, $isOpen ? 'OA_Gold' : 'Controlled');
            }
        }

        return $articles;
    }

    /** @return array<string, mixed> */
    private function describe(ReportRow $row): array
    {
        $platform = $this->request->platform;
        $shown = fn (string $name, mixed $value) => $this->request->shows($name) ? [$name => $value] : [];
        $common = [
            ...$shown('Data_Type', $this->request->type->dataType()),
            ...$shown('Section_Type', 'Article'),
            ...$shown('YOP', $row->year),
            ...$shown('Access_Type', $row->accessType),
            ...$shown('Access_Method', 'Regular'),
        ];

        return match ($this->request->type->level()) {
            ReportType::Title => ['Title' => $this->journalName(), 'Platform' => $platform->name, 'Publisher' => (string) $this->journal->publisher_institution, 'Item_ID' => $this->journalIds(), ...$common],
            ReportType::Item => [
                'Title' => Html::text($row->publication->fullTitle()),
                'Platform' => $platform->name,
                'Publisher' => (string) $this->journal->publisher_institution,
                'Item_ID' => [
                    $platform->proprietary($row->submissionId),
                    ...($row->publication->doi ? [['Type' => 'DOI', 'Value' => $row->publication->doi->doi]] : []),
                ],
                ...($this->request->withParents() ? ['Item_Parent' => ['Item_Name' => $this->journalName(), 'Item_ID' => $this->journalIds(), 'Data_Type' => 'Journal']] : []),
                ...($this->request->shows('Authors') && $row->publication->contributors->isNotEmpty() ? [
                    'Item_Contributors' => $row->publication->contributors->map(fn (Contributor $author) => array_filter([
                        'Type' => 'Author', 'Name' => $author->name(), 'Identifier' => $author->orcid,
                    ]))->values()->all(),
                ] : []),
                ...($this->request->shows('Publication_Date') ? ['Item_Dates' => [['Type' => 'Publication_Date', 'Value' => $row->datePublished]]] : []),
                ...($this->request->shows('Article_Version') ? ['Item_Attributes' => [['Type' => 'Article_Version', 'Value' => 'VoR']]] : []),
                ...$common,
            ],
            default => ['Platform' => $platform->name, ...$common],
        };
    }

    /** @return array<string, string> of the table, by name */
    private function columns(ReportRow $row): array
    {
        $platform = $this->request->platform;
        $shown = fn (string $name, ?string $value) => $this->request->shows($name) ? [$name => (string) $value] : [];
        $common = [
            ...$shown('Data_Type', $this->request->type->dataType()),
            ...$shown('Section_Type', 'Article'),
            ...$shown('YOP', $row->year),
            ...$shown('Access_Type', $row->accessType),
            ...$shown('Access_Method', 'Regular'),
        ];
        $ids = fn (string $prefix, bool $isJournal, ?int $id, ?string $doi) => [
            "{$prefix}DOI" => (string) $doi,
            "{$prefix}Proprietary_ID" => "$platform->id:$id",
            "{$prefix}ISBN" => '',
            "{$prefix}Print_ISSN" => $isJournal ? (string) $this->journal->print_issn : '',
            "{$prefix}Online_ISSN" => $isJournal ? (string) $this->journal->online_issn : '',
            "{$prefix}URI" => '',
        ];
        $publisher = ['Publisher' => (string) $this->journal->publisher_institution, 'Publisher ID' => '', 'Platform' => $platform->name];

        return match ($this->request->type->level()) {
            ReportType::Title => ['Title' => $this->journalName(), ...$publisher, ...$ids('', true, $this->journal->id, null), ...$common],
            ReportType::Item => [
                'Item' => Html::text($row->publication?->fullTitle()),
                ...$publisher,
                ...$shown('Authors', $row->publication?->contributors
                    ->map(fn (Contributor $author) => $author->name().($author->orcid ? " (ORCID:$author->orcid)" : ''))->implode('; ')),
                ...$shown('Publication_Date', $row->datePublished),
                ...$shown('Article_Version', 'VoR'),
                ...$ids('', false, $row->submissionId, $row->publication?->doi?->doi),
                ...($this->request->withParents() ? [
                    'Parent_Title' => $this->journalName(), 'Parent_Authors' => '', 'Parent_Publication_Date' => '', 'Parent_Article_Version' => '', 'Parent_Data_Type' => 'Journal',
                    ...$ids('Parent_', true, $this->journal->id, null),
                ] : []),
                ...$common,
            ],
            default => ['Platform' => $platform->name, ...$common],
        };
    }

    /** @return list<array<string, mixed>> */
    private function performance(ReportRow $row): array
    {
        $performance = [];

        foreach (array_keys($row->numbers) as $month) {
            $first = (string) $month === self::TOTAL ? $this->request->period->from : CarbonImmutable::createFromFormat('!Ym', (string) $month);
            $last = (string) $month === self::TOTAL ? $this->request->period->to : $first->endOfMonth();
            $instances = [];

            foreach ($this->request->metrics() as $metric) {
                if (($count = $row->inMonth($metric, (string) $month)) > 0) {
                    $instances[] = ['Metric_Type' => $metric->value, 'Count' => $count];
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

    private function journalName(): string
    {
        return (string) $this->journal->name->best($this->journal->primary_locale);
    }

    /** @return list<array{Type: string, Value: string}> */
    private function journalIds(): array
    {
        return [
            $this->request->platform->proprietary($this->journal->id),
            ...(filled($this->journal->online_issn) ? [['Type' => 'Online_ISSN', 'Value' => $this->journal->online_issn]] : []),
            ...(filled($this->journal->print_issn) ? [['Type' => 'Print_ISSN', 'Value' => $this->journal->print_issn]] : []),
        ];
    }
}
