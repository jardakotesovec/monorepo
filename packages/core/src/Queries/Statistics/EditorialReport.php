<?php

namespace Pkp\Core\Queries\Statistics;

use Pkp\Core\Usage\Period;

/** The numbers of EditorialStatistics as a table with names, for the page and for the email. */
final readonly class EditorialReport
{
    /** Those that are a part of another one. */
    private const array PARTS = [
        'submissionsDeclinedDeskReject' => 'submissionsDeclined',
        'submissionsDeclinedPostReview' => 'submissionsDeclined',
        'submissionsInProgress' => 'submissionsSkipped',
        'submissionsImported' => 'submissionsSkipped',
        'daysToAccept' => 'daysToDecision',
        'daysToReject' => 'daysToDecision',
        'declinedDeskRate' => 'declineRate',
        'declinedReviewRate' => 'declineRate',
    ];

    /** @var array<string, int|float|null> */
    public array $total;

    /** @var array<string, int|float|null>|null */
    public ?array $inPeriod;

    public function __construct(private EditorialStatistics $statistics, ?Period $period)
    {
        $this->total = $statistics->overview();
        $this->inPeriod = $period ? $statistics->overview($period) : null;
    }

    /** @return list<array{key: string, partOf: string|null, label: string, unit: string, total: int|float|null, averagePerYear: int|null, inPeriod: int|float|null}> */
    public function rows(): array
    {
        $averages = $this->statistics->yearlyAverages();

        return array_map(fn (string $key) => [
            'key' => $key,
            'partOf' => self::PARTS[$key] ?? null,
            'label' => __("stats.name.$key"),
            'unit' => match (true) {
                str_starts_with($key, 'days') => 'days',
                str_ends_with($key, 'Rate') => 'share',
                default => 'submissions',
            },
            'total' => $this->total[$key],
            'averagePerYear' => $averages[$key] ?? null,
            'inPeriod' => $this->inPeriod[$key] ?? null,
        ], array_keys($this->total));
    }

    /**
     * @param  string  $periodName  over the numbers of the period
     * @return list<list<mixed>>
     */
    public function table(string $periodName): array
    {
        return [
            [__('stats.trends'), $periodName, __('stats.total')],
            ...array_map(fn (array $row) => [$row['label'], $row['inPeriod'], $row['total']], $this->rows()),
        ];
    }

    /** @return list<list<mixed>> what is being worked on now */
    public function activeTable(): array
    {
        return [
            [__('stats.submissionsActive'), __('stats.total')],
            ...array_map(fn (array $row) => [$row['stage']->label(), $row['count']], $this->statistics->activeByStage()),
        ];
    }
}
