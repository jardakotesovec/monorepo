<?php

namespace Pkp\Core\Http\Controllers\Api\Statistics;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Counter\Platform;
use Pkp\Core\Counter\Report;
use Pkp\Core\Counter\ReportRequest;
use Pkp\Core\Counter\ReportType;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Usage reports for libraries. Addresses, parameters and answers are those of
 * the COUNTER_SUSHI API, release 5, not those of the rest of this API.
 */
final readonly class CounterController
{
    public function __construct(private CounterReports $reports) {}

    public function status(Context $context): JsonResponse
    {
        return response()->json([
            'Description' => __('sushi.status.description', ['contextName' => (string) $context->name->best($context->primary_locale)]),
            'Service_Active' => true,
        ]);
    }

    public function members(Request $request, Context $context): JsonResponse
    {
        $platform = new Platform($context);
        $customer = $platform->customer($request->query('customer_id'));

        return response()->json([array_filter([
            'Customer_ID' => $customer->id ?? 0,
            'Name' => $platform->nameOf($customer),
            'Institution_ID' => $platform->idsOf($customer),
        ], fn (mixed $value) => $value !== [])]);
    }

    public function reports(): JsonResponse
    {
        return response()->json(array_map(fn (ReportType $type) => [
            'Report_Name' => $type->title,
            'Report_ID' => $type->id(),
            'Release' => '5',
            'Report_Description' => $type->description(),
            'Path' => "reports/$type->name",
        ], $this->reports->all()));
    }

    /** `Accept: text/tab-separated-values` gives the table. */
    public function report(Request $request, Context $context, ReportType $reportType): StreamedResponse
    {
        // Thousands of works take longer than a page. They are read while the report is sent.
        set_time_limit(0);
        $report = new Report($this->reports, new ReportRequest($reportType, new Platform($context), $request->query()));

        if (! str_contains((string) $request->header('Accept'), 'text/tab-separated-values')) {
            return response()->streamJson($report->toArray(), encodingOptions: 0);
        }

        $this->validateForPeople($request, $context, $reportType);

        return Csv::downloadTabSeparated("$context->path-$reportType->name", $report->toTable());
    }

    /**
     * A program finds in the report what was wrong with its parameters. Somebody who
     * filled in the form for the table would have to look for it above the numbers.
     */
    private function validateForPeople(Request $request, Context $context, ReportType $reportType): void
    {
        $request->validate([
            'yop' => ['regex:/^\d{4}(-\d{4})?(\|\d{4}(-\d{4})?)*$/D'],
            'item_id' => ['integer', ...$reportType->isOfContext ? [] : [Rule::exists('submissions', 'submission_id')->where('context_id', $context->id)]],
        ], [
            'yop' => __('manager.statistics.counterR5Report.settings.wrongYOPFormat'),
            'item_id' => __('manager.statistics.counterR5Report.settings.wrongItemId'),
        ]);
    }
}
