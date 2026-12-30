<?php

namespace Pkp\Core\Usage;

use Carbon\CarbonImmutable;

/** Days from the first to the last one, both included. */
final readonly class Period
{
    public function __construct(public CarbonImmutable $from, public CarbonImmutable $to) {}

    /** For places and COUNTER reports, which are only known by month. */
    public function wholeMonths(): self
    {
        return new self($this->from->startOfMonth(), $this->to->endOfMonth()->startOfDay());
    }

    public function contains(?string $time): bool
    {
        return $time !== null && ($day = substr($time, 0, 10)) >= $this->from->toDateString() && $day <= $this->to->toDateString();
    }

    /**
     * Numbers by day as a list without gaps, by day or by month.
     *
     * @param  array<string, int>  $numbers  by date
     * @return list<array{date: string, value: int}> a month is written as 2026-01
     */
    public function timeline(array $numbers, bool $byMonth): array
    {
        $format = $byMonth ? 'Y-m' : 'Y-m-d';
        $values = [];

        for ($day = $this->from; $day <= $this->to; $day = $day->addDay()) {
            $key = $day->format($format);
            $values[$key] = ($values[$key] ?? 0) + ($numbers[$day->toDateString()] ?? 0);
        }

        return array_map(fn (string $date, int $value) => ['date' => $date, 'value' => $value], array_keys($values), $values);
    }

    /** @return array{startDate: string, endDate: string} */
    public function toArray(): array
    {
        return ['startDate' => $this->from->toDateString(), 'endDate' => $this->to->toDateString()];
    }
}
