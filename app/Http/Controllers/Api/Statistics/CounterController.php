<?php

namespace App\Http\Controllers\Api\Statistics;

use App\Counter\Platform;
use App\Counter\Report;
use App\Counter\ReportRequest;
use App\Counter\ReportType;
use App\Models\Journal;
use App\Support\Csv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Usage reports for libraries. Addresses, parameters and answers are those of
 * the COUNTER_SUSHI API, release 5, not those of the rest of this API.
 */
final class CounterController
{
    public function status(Journal $journal): JsonResponse
    {
        return response()->json([
            'Description' => __('sushi.status.description', ['contextName' => (string) $journal->name->best($journal->primary_locale)]),
            'Service_Active' => true,
        ]);
    }

    public function members(Request $request, Journal $journal): JsonResponse
    {
        $platform = new Platform($journal);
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
            'Report_Name' => $type->title(),
            'Report_ID' => $type->id(),
            'Release' => '5',
            'Report_Description' => $type->description(),
            'Path' => "reports/$type->value",
        ], ReportType::cases()));
    }

    /** `Accept: text/tab-separated-values` gives the table. */
    public function report(Request $request, Journal $journal, ReportType $reportType): JsonResponse|StreamedResponse
    {
        $report = new Report(new ReportRequest($reportType, new Platform($journal), $request->query()));

        if (! str_contains((string) $request->header('Accept'), 'text/tab-separated-values')) {
            return response()->json($report->toArray());
        }

        $this->validateForPeople($request, $journal);

        return Csv::downloadTabSeparated("$journal->path-$reportType->value", $report->toTable());
    }

    /**
     * A program finds in the report what was wrong with its parameters. Somebody who
     * filled in the form for the table would have to look for it above the numbers.
     */
    private function validateForPeople(Request $request, Journal $journal): void
    {
        $request->validate([
            'yop' => ['regex:/^\d{4}(-\d{4})?(\|\d{4}(-\d{4})?)*$/D'],
            'item_id' => ['integer', Rule::exists('submissions', 'submission_id')->where('context_id', $journal->id)],
        ], [
            'yop' => __('manager.statistics.counterR5Report.settings.wrongYOPFormat'),
            'item_id' => __('manager.statistics.counterR5Report.settings.wrongItemId'),
        ]);
    }
}
