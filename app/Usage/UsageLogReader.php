<?php

namespace App\Usage;

use App\Enums\UsageFileType;
use App\Enums\UsageType;
use Carbon\CarbonImmutable;
use Illuminate\Support\LazyCollection;

/** Reads a log of the usage statistics, written by this version or an earlier one. */
final readonly class UsageLogReader
{
    public function __construct(private Robots $robots) {}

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
        $type = is_int($entry['assocType'] ?? null) ? UsageType::tryFrom($entry['assocType']) : null;
        $id = fn (string $key) => is_int($entry[$key] ?? null) && $entry[$key] > 0 ? $entry[$key] : null;

        $isComplete = match ($type) {
            null => false,
            UsageType::Homepage => true,
            UsageType::IssueContents => $id('issueId') !== null,
            UsageType::IssueGalley => $id('issueId') !== null && $id('issueGalleyId') !== null,
            UsageType::Abstract, UsageType::Jats => $id('submissionId') !== null,
            UsageType::Galley, UsageType::SupplementaryFile => $id('submissionId') !== null && $id('submissionFileId') !== null,
        };

        if (! $isComplete || ! $time?->isSameDay($day) || $id('contextId') === null
            || ! is_string($ip) || preg_match('/^[a-f0-9]{64}$/D', $ip) !== 1
            || ! is_string($userAgent) || $this->robots->isRobot($userAgent)) {
            return null;
        }

        $isOfIssue = $type === UsageType::IssueContents || $type === UsageType::IssueGalley;
        $isOfSubmission = ! $isOfIssue && $type !== UsageType::Homepage;

        return [
            'date' => $time->toDateTimeString(),
            'ip' => $ip,
            'user_agent' => mb_substr($userAgent, 0, 255),
            'assoc_type' => $type->value,
            'context_id' => $id('contextId'),
            'issue_id' => $isOfIssue ? $id('issueId') : null,
            'issue_galley_id' => $isOfIssue ? $id('issueGalleyId') : null,
            'submission_id' => $isOfSubmission ? $id('submissionId') : null,
            'representation_id' => $isOfSubmission ? $id('representationId') : null,
            'submission_file_id' => $isOfSubmission ? $id('submissionFileId') : null,
            'file_type' => UsageFileType::tryFrom((int) $id('fileType'))?->value,
            'country' => mb_substr((string) ($entry['country'] ?? ''), 0, 2),
            'region' => mb_substr((string) ($entry['region'] ?? ''), 0, 3),
            // As much as the unique index of MySQL takes.
            'city' => mb_substr((string) ($entry['city'] ?? ''), 0, 80),
            'institutions' => array_values(array_filter((array) ($entry['institutionIds'] ?? []), is_int(...))),
        ];
    }
}
