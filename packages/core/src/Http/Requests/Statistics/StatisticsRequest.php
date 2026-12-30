<?php

namespace Pkp\Core\Http\Requests\Statistics;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Usage\Period;

/** Statistics of some days. The numbers of today are not there before tomorrow. */
class StatisticsRequest extends ListRequest
{
    /** There was none of our applications before. */
    protected const string EARLIEST = '2001-01-01';

    public function rules(): array
    {
        return [
            ...$this->routeIs('*.timeline') ? ['interval' => ['in:day,month']] : parent::rules(),
            'startDate' => ['date_format:Y-m-d', 'after_or_equal:'.self::EARLIEST, 'before:today'],
            'endDate' => ['date_format:Y-m-d', 'after_or_equal:'.($this->isDate('startDate') ? 'startDate' : self::EARLIEST), 'before:today'],
        ];
    }

    /** @param string|null $earliest where to begin if the client does not say */
    public function period(?string $earliest): Period
    {
        $yesterday = CarbonImmutable::yesterday();
        $to = $this->filled('endDate') ? CarbonImmutable::parse($this->validated('endDate')) : $yesterday;
        $from = CarbonImmutable::parse($this->validated('startDate') ?? max(self::EARLIEST, substr($earliest ?? $to->toDateString(), 0, 10)));

        return new Period($from->min($to), $to);
    }

    /** @return Period|null null for all days */
    public function periodIfAny(): ?Period
    {
        return $this->filled('startDate') || $this->filled('endDate') ? $this->period(self::EARLIEST) : null;
    }

    public function byMonth(): bool
    {
        return $this->validated('interval') === 'month';
    }

    /**
     * What the statistics are limited to besides the days, for people.
     *
     * @return list<array{string, string}>
     */
    public function description(): array
    {
        $search = trim((string) $this->validated('search'));

        return $search === '' ? [] : [[__('common.searchPhrase'), $search]];
    }

    private function isDate(string $name): bool
    {
        return is_string($this->input($name)) && Date::hasFormat($this->input($name), 'Y-m-d');
    }
}
