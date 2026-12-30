<?php

namespace App\Website;

use App\Usage\ArticleUsageNumbers;
use Carbon\CarbonImmutable;

/** The downloads of an article as bars: by month, or by year if it is online for long. */
final readonly class UsageChart
{
    private const int MONTHS = 24;

    /**
     * @param  list<array{name: string, value: int, height: float}>  $bars  height from 0 to 1
     * @param  int  $top  the value at the upper end of the scale
     */
    private function __construct(public array $bars, public int $top) {}

    public static function of(ArticleUsageNumbers $usage): self
    {
        $byYear = count($usage->downloadsByMonth) > self::MONTHS;
        $values = [];

        foreach ($usage->downloadsByMonth as $month => $value) {
            $key = $byYear ? substr($month, 0, 4) : $month;
            $values[$key] = ($values[$key] ?? 0) + $value;
        }

        $top = self::roundUp(max(1, ...array_values($values)));
        $bars = [];

        foreach ($values as $key => $value) {
            $bars[] = [
                'name' => $byYear ? (string) $key : CarbonImmutable::parse("$key-01")->locale(app()->getLocale())->isoFormat('MMMM YYYY'),
                'value' => $value,
                'height' => round($value / $top, 4),
            ];
        }

        return new self($bars, $top);
    }

    /** To a number that is easy to read and can be halved: 2, 4, 10, 20, 40, 60, 80, 100, 200 … */
    private static function roundUp(int $value): int
    {
        $magnitude = 10 ** (strlen((string) $value) - 1);

        foreach ([1, 2, 4, 6, 8, 10] as $step) {
            $top = $step * $magnitude;

            if ($top >= $value && $top % 2 === 0) {
                return $top;
            }
        }

        return 10 * $magnitude;
    }
}
