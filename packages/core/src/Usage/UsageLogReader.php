<?php

namespace Pkp\Core\Usage;

use Carbon\CarbonImmutable;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;
use Pkp\Core\Enums\UsageFileType;

/** Reads a log of the usage statistics, written by this version or an earlier one. */
final readonly class UsageLogReader
{
    public function __construct(private Robots $robots, private UsageTables $tables) {}

    /**
     * Visits of people. Lines that make no sense are left out.
     *
     * @return LazyCollection<int, array<string, mixed>> by the number of the line
     */
    public function read(string $path, CarbonImmutable $day): LazyCollection
    {
        return LazyCollection::make(function () use ($path, $day) {
            // Reads files that are not compressed, too.
            $file = gzopen($path, 'rb');

            try {
                for ($number = 1; ($line = gzgets($file)) !== false; $number++) {
                    if (($visit = $this->parse($line, $day)) !== null) {
                        yield $number => $visit;
                    }
                }
            } finally {
                gzclose($file);
            }
        });
    }

    /** @return array<string, mixed>|null */
    private function parse(string $line, CarbonImmutable $day): ?array
    {
        $entry = json_decode($line, true);

        if (! is_array($entry)) {
            return null;
        }

        $time = is_string($entry['time'] ?? null) ? CarbonImmutable::createFromFormat('Y-m-d H:i:s', $entry['time']) : null;
        $ip = $entry['ip'] ?? null;
        $userAgent = $entry['userAgent'] ?? '';
        $about = $this->about($entry);

        if ($about === null || ! $time?->isSameDay($day)
            || ! is_string($ip) || preg_match('/^[a-f0-9]{64}$/D', $ip) !== 1
            || ! is_string($userAgent) || $this->robots->isRobot($userAgent)) {
            return null;
        }

        return [
            'date' => $time->toDateTimeString(),
            'ip' => $ip,
            'user_agent' => mb_substr($userAgent, 0, 255),
            'assoc_type' => $entry['assocType'],
            ...$about,
            'file_type' => is_int($entry['fileType'] ?? null) ? UsageFileType::tryFrom($entry['fileType'])?->value : null,
            'country' => mb_substr((string) ($entry['country'] ?? ''), 0, 2),
            'region' => mb_substr((string) ($entry['region'] ?? ''), 0, 3),
            // As much as the unique index of MySQL takes.
            'city' => mb_substr((string) ($entry['city'] ?? ''), 0, 80),
            'institutions' => array_values(array_filter((array) ($entry['institutionIds'] ?? []), is_int(...))),
        ];
    }

    /**
     * The ids that belong to a visit of this kind.
     *
     * @param  array<string, mixed>  $entry
     * @return array<string, int|null>|null by column, null if one is missing or nobody counts this kind
     */
    private function about(array $entry): ?array
    {
        $type = $entry['assocType'] ?? null;
        $table = is_int($type) ? array_find($this->tables->daily(), fn (DailyTable $table) => isset($table->types[$type])) : null;

        if ($table === null) {
            return null;
        }

        $ids = [];

        foreach (array_keys($this->tables->references()) as $column) {
            $id = $entry[Str::camel($column)] ?? null;
            $ids[$column] = in_array($column, $table->by, true) && is_int($id) && $id > 0 ? $id : null;
        }

        return array_any(['context_id', ...$table->types[$type]], fn (string $column) => $ids[$column] === null) ? null : $ids;
    }
}
