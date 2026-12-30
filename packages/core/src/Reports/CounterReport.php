<?php

namespace Pkp\Core\Reports;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Counter\CounterException;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Counter\Platform;
use Pkp\Core\Counter\Report as CounterTable;
use Pkp\Core\Counter\ReportLevel;
use Pkp\Core\Counter\ReportRequest as CounterRequest;
use Pkp\Core\Counter\ReportType;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;

/** The usage reports for libraries as a file. Programs ask for them at the COUNTER_SUSHI addresses. */
final readonly class CounterReport implements Report
{
    public function __construct(private CurrentContext $current, private CounterReports $reports) {}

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
    public function permission(): ContextPermission
    {
        return $this->current->get()?->hasPublicCounterReports() ? ContextPermission::ViewStatistics : ContextPermission::ViewCounterReports;
    }

    /** The last twelve months whose numbers are complete. */
    public function options(Context $context, User $user): array
    {
        $thisMonth = CarbonImmutable::today()->startOfMonth();

        return [
            Field::string('report')->rules('required')->default($this->mostWanted()->name)
                ->options(collect($this->reports->all())->mapWithKeys(fn (ReportType $type) => [$type->name => "{$type->id()}: $type->title"])->all())
                ->label('manager.statistics.reports.counter.report'),
            Field::date('start_date')->rules('required')->default($thisMonth->subMonths(12))
                ->label('manager.statistics.counterR5Report.settings.startDate'),
            Field::date('end_date')->rules('required')->default($thisMonth->subDay())
                ->label('manager.statistics.counterR5Report.settings.endDate'),
            Field::integer('institution')->default(0)
                ->options([0 => 'manager.statistics.reports.counter.everybody'] + self::institutions($context))
                ->label('manager.statistics.reports.counter.institution'),
        ];
    }

    public function rows(ReportRequest $request): iterable
    {
        try {
            $type = array_find($this->reports->all(), fn (ReportType $type) => $type->name === $request->option('report'));

            return new CounterTable($this->reports, new CounterRequest($type, new Platform($request->context), [
                'customer_id' => (string) $request->option('institution'),
                'begin_date' => $request->option('start_date')->format('Y-m'),
                'end_date' => $request->option('end_date')->format('Y-m'),
            ]))->toTable();
        } catch (CounterException $exception) {
            // The other parameters are always right.
            throw ValidationException::withMessages(['endDate' => $exception->toArray()['Data']]);
        }
    }

    /** What libraries ask for first: how much their readers use of each title. */
    private function mostWanted(): ReportType
    {
        $reports = $this->reports->all();

        return array_find($reports, fn (ReportType $type) => $type->level === ReportLevel::Title && $type->attributes === []) ?? $reports[0];
    }

    /** @return array<int, string> names by id */
    private static function institutions(Context $context): array
    {
        return $context->institutions()->get()->mapWithKeys(fn (Institution $institution) => [$institution->id => (string) $institution->name])->all();
    }
}
