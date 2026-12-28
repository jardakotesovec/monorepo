<?php

namespace App\Reports;

use App\Access\JournalPermission;
use App\Counter\CounterException;
use App\Counter\Platform;
use App\Counter\Report as CounterTable;
use App\Counter\ReportRequest as CounterRequest;
use App\Counter\ReportType;
use App\Extensions\Contracts\Report;
use App\Fields\Field;
use App\Models\Institution;
use App\Models\Journal;
use App\Models\User;
use App\Support\CurrentJournal;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** The usage reports for libraries as a file. Programs ask for them at the COUNTER_SUSHI addresses. */
final readonly class CounterReport implements Report
{
    public function __construct(private CurrentJournal $current) {}

    public function name(): string
    {
        return 'counter';
    }

    public function title(): string
    {
        return __('manager.statistics.counterR5Reports');
    }

    public function description(): string
    {
        return __('manager.statistics.counterR5Reports.about');
    }

    /** As the addresses for programs. */
    public function permission(): JournalPermission
    {
        return $this->current->get()?->hasPublicCounterReports() ? JournalPermission::ViewStatistics : JournalPermission::ViewCounterReports;
    }

    /** The last twelve months whose numbers are complete. */
    public function options(Journal $journal, User $user): array
    {
        $thisMonth = CarbonImmutable::today()->startOfMonth();

        return [
            Field::string('report')->rules('required')->default(ReportType::JournalUsage->value)
                ->options(collect(ReportType::cases())->mapWithKeys(fn (ReportType $type) => [$type->value => "{$type->id()}: {$type->title()}"])->all())
                ->label('manager.statistics.reports.counter.report'),
            Field::date('start_date')->rules('required')->default($thisMonth->subMonths(12))
                ->label('manager.statistics.counterR5Report.settings.startDate'),
            Field::date('end_date')->rules('required')->default($thisMonth->subDay())
                ->label('manager.statistics.counterR5Report.settings.endDate'),
            Field::integer('institution')->default(0)
                ->options([0 => 'manager.statistics.reports.counter.everybody'] + self::institutions($journal))
                ->label('manager.statistics.reports.counter.institution'),
        ];
    }

    public function rows(ReportRequest $request): iterable
    {
        try {
            return new CounterTable(new CounterRequest(ReportType::from($request->option('report')), new Platform($request->journal), [
                'customer_id' => (string) $request->option('institution'),
                'begin_date' => $request->option('start_date')->format('Y-m'),
                'end_date' => $request->option('end_date')->format('Y-m'),
            ]))->toTable();
        } catch (CounterException $exception) {
            // The other parameters are always right.
            throw ValidationException::withMessages(['endDate' => $exception->toArray()['Data']]);
        }
    }

    /** @return array<int, string> names by id */
    private static function institutions(Journal $journal): array
    {
        return $journal->institutions()->get()->mapWithKeys(fn (Institution $institution) => [$institution->id => (string) $institution->name])->all();
    }
}
