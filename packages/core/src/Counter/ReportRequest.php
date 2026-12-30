<?php

namespace Pkp\Core\Counter;

use Carbon\CarbonImmutable;
use Pkp\Core\Models\Institution;
use Pkp\Core\Usage\Period;

/**
 * What a client wants to know, from the parameters of the standard. What makes
 * no sense is left out and mentioned in the report.
 */
final class ReportRequest
{
    public readonly ?Institution $customer;

    /** @var Period|null null if there cannot be anything for these dates */
    public readonly ?Period $period;

    /** @var array<string, string> name => value, as they are repeated in the report */
    public private(set) array $filters = [];

    /** @var array<string, string> */
    public private(set) array $attributes = [];

    /** @var list<CounterException> */
    public private(set) array $warnings = [];

    /** @param array<string, mixed> $parameters */
    public function __construct(public readonly ReportType $type, public readonly Platform $platform, array $parameters)
    {
        $missing = array_values(array_filter(['customer_id', 'begin_date', 'end_date'], fn (string $name) => ! isset($parameters[$name])));

        if ($missing !== []) {
            throw Platform::insufficient('sushi.exception.1030.missing', ...$missing);
        }

        $this->customer = $platform->customer($parameters['customer_id']);
        $this->readDates($parameters['begin_date'], $parameters['end_date']);

        // Browsers add "_" to get around their cache.
        $known = ['customer_id', 'begin_date', 'end_date', 'platform', '_', ...array_keys($type->filters), ...array_keys($type->attributes)];
        $unknown = array_diff(array_keys($parameters), $known);

        if ($unknown !== []) {
            $this->warn(3050, 'Parameter Not Recognized in this Context', 'sushi.exception.3050', ['params' => implode(', ', $unknown)]);
        }

        $this->readFilters($parameters);
        $this->readAttributes($parameters);
    }

    /** @return list<string> the names of those numbers that the client wants to have */
    public function metrics(): array
    {
        return array_values(array_filter(array_keys($this->type->metrics), fn (string $metric) => $this->allows('Metric_Type', $metric)));
    }

    /** Whether the client wants to have things of this kind. */
    public function allows(string $filter, string $value): bool
    {
        return ! isset($this->filters[$filter]) || in_array($value, explode('|', $this->filters[$filter]), true);
    }

    public function allowsYear(string $year): bool
    {
        return ! isset($this->filters['YOP']) || array_any(explode('|', $this->filters['YOP']), function (string $range) use ($year) {
            [$first, $last] = [...explode('-', $range), $range];

            return $year >= $first && $year <= $last;
        });
    }

    public function shows(string $attribute): bool
    {
        return isset($this->attributes['Attributes_To_Show']) && in_array($attribute, explode('|', $this->attributes['Attributes_To_Show']), true);
    }

    /** Whether the report is about one of these attributes: it shows them, or is limited to some values. */
    public function uses(string ...$attributes): bool
    {
        return array_any($attributes, fn (string $name) => $this->shows($name) || isset($this->filters[$name]));
    }

    /** The only item that the client wants to know about, null for all. */
    public function itemId(): ?int
    {
        return isset($this->filters['Item_Id']) ? (int) $this->filters['Item_Id'] : null;
    }

    public function byMonth(): bool
    {
        return ($this->attributes['granularity'] ?? 'Month') === 'Month';
    }

    public function withParents(): bool
    {
        return ($this->attributes['Include_Parent_Details'] ?? 'False') === 'True';
    }

    /** @param array<string, string> $parameters */
    public function warn(int $number, string $title, string $message, array $parameters = [], string $severity = 'Warning'): void
    {
        $this->warnings[] = new CounterException($number, $severity, $title, __($message, $parameters));
    }

    private function readDates(mixed $begin, mixed $end): void
    {
        [$from, $to] = [$this->toDate($begin), $this->toDate($end)];
        $lastDay = Platform::lastDay();

        if ($from === null || $to === null || $from->startOfMonth() > $to || $from > $lastDay) {
            throw new CounterException(3020, 'Error', 'Invalid Date Arguments', __($from === null || $to === null ? 'sushi.exception.3020.dateFormat' : 'sushi.exception.3020.dateRange'));
        }

        $asked = ['beginDate' => $begin, 'endDate' => $end];
        $firstDay = $this->platform->firstDay();

        if ($to->startOfMonth() > $lastDay) {
            $this->warn(3031, 'Usage Not Ready for Requested Dates', 'sushi.exception.3031', [...$asked, 'lastDate' => $lastDay->toDateString()]);
        }

        if ($firstDay !== null && $from->endOfMonth() < $firstDay) {
            $this->warn(3032, 'Usage No Longer Available for Requested Dates', 'sushi.exception.3032', [...$asked, 'earliestDate' => $firstDay->toDateString()]);
        }

        if ((strlen($begin) > 7 && $from->day !== 1) || (strlen($end) > 7 && ! $to->isLastOfMonth())) {
            $this->warn(1, 'Wrong Requested Dates', 'sushi.exception.1', $asked);
        }

        $period = new Period(max($from->startOfMonth(), $firstDay ?? $from->startOfMonth()), $to->endOfMonth()->startOfDay()->min($lastDay));
        $this->period = $firstDay === null || $period->from > $period->to ? null : $period;
        $this->filters = [
            'Begin_Date' => ($this->period->from ?? $from->startOfMonth())->toDateString(),
            'End_Date' => ($this->period->to ?? $to->endOfMonth())->toDateString(),
        ];
    }

    private function toDate(mixed $text): ?CarbonImmutable
    {
        return is_string($text) && preg_match('/^(\d{4})-(\d\d)(?:-(\d\d))?$/D', $text, $parts) === 1 && checkdate((int) $parts[2], (int) ($parts[3] ?? 1), (int) $parts[1])
            ? CarbonImmutable::create((int) $parts[1], (int) $parts[2], (int) ($parts[3] ?? 1))
            : null;
    }

    /** @param array<string, mixed> $parameters */
    private function readFilters(array $parameters): void
    {
        $refused = [];

        foreach ($this->type->filters as $name => $possible) {
            if (! isset($parameters[$name]) || $name === 'item_id') {
                continue;
            }

            $values = is_string($parameters[$name]) ? explode('|', $parameters[$name]) : [];
            $accepted = array_values(array_filter($values, fn (string $value) => $possible === null ? preg_match('/^\d{4}(-\d{4})?$/D', $value) === 1 : in_array($value, $possible, true)));

            if ($accepted !== []) {
                $this->filters[$name === 'yop' ? 'YOP' : self::toName($name)] = implode('|', $accepted);
            }

            if ($accepted !== $values || $values === []) {
                $refused[] = "$name=".implode('|', array_diff($values, $accepted));
            }
        }

        if (isset($parameters['item_id']) && array_key_exists('item_id', $this->type->filters)) {
            $this->readItem((string) (is_scalar($parameters['item_id']) ? $parameters['item_id'] : ''));
        }

        if (isset($parameters['platform']) && $parameters['platform'] !== $this->platform->name) {
            $refused[] = 'platform='.(is_scalar($parameters['platform']) ? $parameters['platform'] : '');
        }

        if ($refused !== []) {
            $this->warn(3060, 'Invalid ReportFilter Value', 'sushi.exception.3060', ['filterValues' => implode(', ', $refused)]);
        }

        $this->filters = [...$this->filters, ...$this->type->fixedFilters];
    }

    private function readItem(string $value): void
    {
        $ids = explode('|', $value);

        if (! ctype_digit($ids[0]) || strlen($ids[0]) > 17) {
            $this->warn(2, 'Invalid Item_Id', 'sushi.exception.2', ['itemId' => $ids[0]]);

            return;
        }

        $this->filters['Item_Id'] = $ids[0];

        if (count($ids) > 1) {
            $this->warn(3, 'Wrong Item_Id Value', 'sushi.exception.3', ['itemIdValues' => implode('|', array_slice($ids, 1))]);
        }
    }

    /** @param array<string, mixed> $parameters */
    private function readAttributes(array $parameters): void
    {
        $refused = [];

        foreach ($this->type->attributes as $name => $possible) {
            if (! isset($parameters[$name])) {
                continue;
            }

            $values = is_string($parameters[$name]) ? explode('|', $parameters[$name]) : [];
            $accepted = array_values(array_intersect($possible, $values));

            if ($accepted !== []) {
                $this->attributes[$name === 'granularity' ? $name : self::toName($name)] = implode('|', $accepted);
            }

            if (array_diff($values, $accepted) !== [] || $values === []) {
                $refused[] = "$name=".implode('|', array_diff($values, $accepted));
            }
        }

        if ($refused !== []) {
            $this->warn(3062, 'Invalid ReportAttribute Value', 'sushi.exception.3062', ['attributeValues' => implode(', ', $refused)]);
        }

        $this->attributes = [...$this->attributes, ...$this->type->fixedAttributes];
    }

    /** "attributes_to_show" is "Attributes_To_Show" in the report. */
    private static function toName(string $parameter): string
    {
        return ucwords($parameter, '_');
    }
}
