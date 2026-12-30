<?php

namespace App\Counter;

use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Pkp\Core\Counter\CounterNumbers;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Counter\ReportLevel;
use Pkp\Core\Counter\ReportRequest;
use Pkp\Core\Counter\ReportRow;
use Pkp\Core\Counter\ReportType;
use Pkp\Core\Counter\WorkInReport;

/** For COUNTER a book is a title. The whole book and its chapters are the items in it. */
final readonly class ReportsOfPresses implements CounterReports
{
    /** Only what everybody can read is counted. */
    private const string ACCESS = 'OA_Gold';

    /** Section type => numbers. */
    private const array OF_SECTIONS = [
        'Book' => [
            'Total_Item_Investigations' => 'sum(metric_book_investigations)',
            'Unique_Item_Investigations' => 'sum(metric_book_investigations_unique)',
            'Total_Item_Requests' => 'sum(metric_book_requests)',
            'Unique_Item_Requests' => 'sum(metric_book_requests_unique)',
        ],
        'Chapter' => [
            'Total_Item_Investigations' => 'sum(metric_chapter_investigations)',
            'Unique_Item_Investigations' => 'sum(metric_chapter_investigations_unique)',
            'Total_Item_Requests' => 'sum(metric_chapter_requests)',
            'Unique_Item_Requests' => 'sum(metric_chapter_requests_unique)',
        ],
    ];

    /** Whoever reads two chapters has read one title. */
    private const array OF_TITLES = [
        'Unique_Title_Investigations' => 'sum(metric_title_investigations_unique)',
        'Unique_Title_Requests' => 'sum(metric_title_requests_unique)',
    ];

    private const array ALL = [
        'Total_Item_Investigations' => 'sum(metric_book_investigations + metric_chapter_investigations)',
        'Unique_Item_Investigations' => 'sum(metric_book_investigations_unique + metric_chapter_investigations_unique)',
        'Total_Item_Requests' => 'sum(metric_book_requests + metric_chapter_requests)',
        'Unique_Item_Requests' => 'sum(metric_book_requests_unique + metric_chapter_requests_unique)',
        ...self::OF_TITLES,
    ];

    public function __construct(private CounterNumbers $numbers) {}

    public function all(): array
    {
        $requests = array_filter(self::ALL, fn (string $name) => str_ends_with($name, 'Requests'), ARRAY_FILTER_USE_KEY);

        return [
            ReportType::platform('Book', self::ALL),
            ReportType::platformUsage('Book', $requests),
            new ReportType('tr', 'Title Master Report', ReportLevel::Title, 'Book', self::ALL,
                filters: ['yop' => null, 'item_id' => null, 'access_type' => [self::ACCESS], 'section_type' => array_keys(self::OF_SECTIONS)],
                attributes: ['attributes_to_show' => ['Data_Type', 'Section_Type', 'YOP', 'Access_Type', 'Access_Method'], ...ReportType::GRANULARITY]),
            new ReportType('tr_b3', 'Book Usage by Access Type', ReportLevel::Title, 'Book', self::ALL, fixedFilters: ['Data_Type' => 'Book']),
        ];
    }

    public function rows(ReportRequest $request): Enumerable
    {
        if ($request->type->level === ReportLevel::Platform) {
            return $this->numbers->together($request);
        }

        return $request->uses('Section_Type')
            ? $this->numbers->inPortions($request, fn (Collection $ids) => $this->bySection($request, $ids), $request->itemId())
            : $this->numbers->byWork($request, fn () => self::ACCESS, ['doi'], $request->itemId());
    }

    public function describe(ReportRow $row, ReportRequest $request): array
    {
        return $request->type->level === ReportLevel::Platform
            ? ['Platform' => $request->platform->name]
            : WorkInReport::of($row, $request, (string) $request->platform->context->publisher);
    }

    /**
     * A book has a row for itself, one for its chapters, and one for the title, which is in no section. Without the
     * attribute they are one row, but only with the sections that the client asked for.
     *
     * @param  Collection<int, int>  $ids  of submissions
     * @return Collection<int, ReportRow>
     */
    private function bySection(ReportRequest $request, Collection $ids): Collection
    {
        $rowsOf = fn (array $metrics, ?string $section = null) => $this->numbers->ofWorks($ids, $request, fn () => self::ACCESS, ['doi'], $metrics, $section);
        $rows = collect(self::OF_SECTIONS)
            ->filter(fn (array $metrics, string $section) => $request->allows('Section_Type', $section))
            ->flatMap(fn (array $metrics, string $section) => $rowsOf($metrics, $section));

        if (! isset($request->filters['Section_Type'])) {
            $rows = $rows->concat($rowsOf(self::OF_TITLES));
        }

        $books = $rows->groupBy(fn (ReportRow $row) => $row->publication->submission_id)->sortKeys();

        return $request->shows('Section_Type')
            ? $books->flatten(1)
            : $books->map(fn (Collection $sections) => $sections->reduce(fn (?ReportRow $book, ReportRow $section) => $book?->add($section->numbers) ?? $section))->values();
    }
}
