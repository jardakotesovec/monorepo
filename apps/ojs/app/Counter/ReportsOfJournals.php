<?php

namespace App\Counter;

use App\Enums\PublicationAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\LazyCollection;
use Pkp\Core\Counter\CounterNumbers;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Counter\ReportLevel;
use Pkp\Core\Counter\ReportRequest;
use Pkp\Core\Counter\ReportRow;
use Pkp\Core\Counter\ReportType;
use Pkp\Core\Counter\WorkInReport;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;

/** For COUNTER the journal is the title, and its articles are items in it. */
final readonly class ReportsOfJournals implements CounterReports
{
    private const array WORK_FILTERS = ['yop' => null, 'item_id' => null, 'access_type' => ['OA_Gold', 'Controlled']];

    public function __construct(private CounterNumbers $numbers) {}

    public function all(): array
    {
        return [
            ReportType::platform('Journal', ReportType::OF_ITEMS),
            ReportType::platformUsage('Journal', ReportType::REQUESTS_OF_ITEMS),
            new ReportType('tr', 'Title Master Report', ReportLevel::Title, 'Journal', ReportType::OF_ITEMS,
                filters: [...self::WORK_FILTERS, 'section_type' => ['Article']],
                attributes: ['attributes_to_show' => ['Data_Type', 'Section_Type', 'YOP', 'Access_Type', 'Access_Method'], ...ReportType::GRANULARITY],
                isOfContext: true),
            new ReportType('tr_j3', 'Journal Usage by Access Type', ReportLevel::Title, 'Journal', ReportType::OF_ITEMS,
                fixedFilters: ['Data_Type' => 'Journal'],
                fixedAttributes: ['Attributes_To_Show' => 'Access_Type']),
            new ReportType('ir', 'Item Master Report', ReportLevel::Item, 'Article', ReportType::OF_ITEMS,
                filters: self::WORK_FILTERS,
                attributes: [
                    'attributes_to_show' => ['Authors', 'Publication_Date', 'Article_Version', 'Data_Type', 'YOP', 'Access_Type', 'Access_Method'],
                    'include_component_details' => ['False'],
                    'include_parent_details' => ['False', 'True'],
                    ...ReportType::GRANULARITY,
                ]),
            new ReportType('ir_a1', 'Journal Article Requests', ReportLevel::Item, 'Article', ReportType::REQUESTS_OF_ITEMS,
                fixedFilters: ['Data_Type' => 'Article', 'Parent_Data_Type' => 'Journal'],
                fixedAttributes: ['Attributes_To_Show' => 'Article_Version|Authors|Access_Type|Publication_Date', 'Include_Parent_Details' => 'True']),
        ];
    }

    public function rows(ReportRequest $request): Enumerable
    {
        return match ($request->type->level) {
            ReportLevel::Platform => $this->numbers->together($request),
            ReportLevel::Title => $this->ofJournal($request),
            ReportLevel::Item => $this->ofArticles($request, ['issue', 'doi', 'contributors'], $request->itemId()),
        };
    }

    public function describe(ReportRow $row, ReportRequest $request): array
    {
        $journal = $request->platform->context;
        $publisher = (string) $journal->publisher_institution;
        $name = (string) $journal->name->best($journal->primary_locale);
        $ids = [
            $request->platform->proprietary($journal->id),
            ...(filled($journal->online_issn) ? [['Type' => 'Online_ISSN', 'Value' => $journal->online_issn]] : []),
            ...(filled($journal->print_issn) ? [['Type' => 'Print_ISSN', 'Value' => $journal->print_issn]] : []),
        ];

        return match ($request->type->level) {
            ReportLevel::Platform => ['Platform' => $request->platform->name],
            ReportLevel::Title => ['Title' => $name, 'Platform' => $request->platform->name, 'Publisher' => $publisher, 'Item_ID' => $ids],
            ReportLevel::Item => [
                ...WorkInReport::of($row, $request, $publisher),
                ...($request->withParents() ? ['Item_Parent' => ['Item_Name' => $name, 'Item_ID' => $ids, 'Data_Type' => 'Journal']] : []),
            ],
        };
    }

    /**
     * One row, or one for each year and kind of access.
     *
     * @return Collection<int, ReportRow>
     */
    private function ofJournal(ReportRequest $request): Collection
    {
        // Here the item is the journal.
        if (! in_array($request->itemId(), [null, $request->platform->context->id], true)) {
            return collect();
        }

        if (! $request->uses('YOP', 'Access_Type')) {
            return $this->numbers->together($request, new ReportRow(sectionType: 'Article'));
        }

        $sums = [];

        foreach ($this->ofArticles($request, ['issue']) as $article) {
            $key = ($request->shows('YOP') ? $article->year : '').' '.($request->shows('Access_Type') ? $article->accessType : '');
            $sums[$key] ??= new ReportRow(year: $article->year, accessType: $article->accessType, sectionType: 'Article');
            $sums[$key]->add($article->numbers);
        }

        return collect($sums)->sortKeys()->values();
    }

    /**
     * @param  list<string>  $with
     * @return LazyCollection<int, ReportRow>
     */
    private function ofArticles(ReportRequest $request, array $with, ?int $submissionId = null): LazyCollection
    {
        return $this->numbers->byWork($request, fn (Publication $article) => self::accessTo($article, $request->platform->context), $with, $submissionId);
    }

    private static function accessTo(Publication $article, Journal $journal): string
    {
        $isOpen = $journal->publishing_mode === PublishingMode::OpenAccess
            || PublicationAccess::of($article) === PublicationAccess::Open || $article->issue?->isOpenAccess();

        return $isOpen ? 'OA_Gold' : 'Controlled';
    }
}
