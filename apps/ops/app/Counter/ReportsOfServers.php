<?php

namespace App\Counter;

use Illuminate\Support\Enumerable;
use Pkp\Core\Counter\CounterNumbers;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Counter\ReportLevel;
use Pkp\Core\Counter\ReportRequest;
use Pkp\Core\Counter\ReportRow;
use Pkp\Core\Counter\ReportType;
use Pkp\Core\Counter\WorkInReport;

/** For COUNTER a server is a repository, and a preprint is an item in it that belongs to no title. */
final readonly class ReportsOfServers implements CounterReports
{
    /** Everybody can read a preprint. */
    private const string ACCESS = 'OA_Gold';

    public function __construct(private CounterNumbers $numbers) {}

    public function all(): array
    {
        return [
            ReportType::platform('Repository', ReportType::OF_ITEMS),
            ReportType::platformUsage('Repository', ReportType::REQUESTS_OF_ITEMS),
            new ReportType('ir', 'Item Master Report', ReportLevel::Item, 'Repository_Item', ReportType::OF_ITEMS,
                filters: ['yop' => null, 'item_id' => null, 'access_type' => [self::ACCESS]],
                attributes: [
                    'attributes_to_show' => ['Authors', 'Publication_Date', 'Article_Version', 'Data_Type', 'YOP', 'Access_Type', 'Access_Method'],
                    'include_component_details' => ['False'],
                    'include_parent_details' => ['False'],
                    ...ReportType::GRANULARITY,
                ]),
        ];
    }

    public function rows(ReportRequest $request): Enumerable
    {
        return $request->type->level === ReportLevel::Platform
            ? $this->numbers->together($request)
            : $this->numbers->byWork($request, fn () => self::ACCESS, ['doi', 'contributors'], $request->itemId());
    }

    /** A server has no setting for a publisher, so it is the platform. */
    public function describe(ReportRow $row, ReportRequest $request): array
    {
        return $request->type->level === ReportLevel::Platform
            ? ['Platform' => $request->platform->name]
            : WorkInReport::of($row, $request, $request->platform->name);
    }
}
