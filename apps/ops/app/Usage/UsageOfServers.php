<?php

namespace App\Usage;

use App\Enums\UsageType;
use Pkp\Core\Usage\DailyTable;
use Pkp\Core\Usage\UsageTables;

/** Readers open the home page of a server and its preprints. */
final class UsageOfServers implements UsageTables
{
    public function references(): array
    {
        return [
            'context_id' => ['servers', 'server_id'],
            'submission_id' => ['submissions', 'submission_id'],
            'representation_id' => ['publication_galleys', 'galley_id'],
            'submission_file_id' => ['submission_files', 'submission_file_id'],
        ];
    }

    public function daily(): array
    {
        return [
            new DailyTable('metrics_context', ['context_id'], [UsageType::Homepage->value => []]),
            new DailyTable('metrics_submission', ['context_id', 'submission_id', 'representation_id', 'submission_file_id', 'file_type', 'assoc_type'], [
                UsageType::Preprint->value => ['submission_id'],
                UsageType::Galley->value => ['submission_id', 'submission_file_id'],
                UsageType::SupplementaryFile->value => ['submission_id', 'submission_file_id'],
            ]),
        ];
    }

    public function counterColumns(): array
    {
        // The full text was opened.
        $isRequest = 'assoc_type = '.UsageType::Galley->value;

        return [
            'metric_investigations' => 'count(*)',
            'metric_investigations_unique' => 'count(distinct '.self::VISITOR.')',
            'metric_requests' => "count(case when $isRequest then 1 end)",
            'metric_requests_unique' => "count(distinct case when $isRequest then ".self::VISITOR.' end)',
        ];
    }

    public function hasJats(): bool
    {
        return false;
    }
}
