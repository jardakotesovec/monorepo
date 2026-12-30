<?php

namespace App\Usage;

use App\Enums\UsageType;
use Pkp\Core\Usage\DailyTable;
use Pkp\Core\Usage\UsageTables;

/** Readers open the home page of a journal, its issues and its articles. */
final class UsageOfJournals implements UsageTables
{
    public function references(): array
    {
        return [
            'context_id' => ['journals', 'journal_id'],
            'issue_id' => ['issues', 'issue_id'],
            'issue_galley_id' => ['issue_galleys', 'galley_id'],
            'submission_id' => ['submissions', 'submission_id'],
            'representation_id' => ['publication_galleys', 'galley_id'],
            'submission_file_id' => ['submission_files', 'submission_file_id'],
        ];
    }

    public function daily(): array
    {
        return [
            new DailyTable('metrics_context', ['context_id'], [UsageType::Homepage->value => []]),
            new DailyTable('metrics_issue', ['context_id', 'issue_id', 'issue_galley_id'], [
                UsageType::IssueContents->value => ['issue_id'],
                UsageType::IssueGalley->value => ['issue_id', 'issue_galley_id'],
            ]),
            new DailyTable('metrics_submission', ['context_id', 'submission_id', 'representation_id', 'submission_file_id', 'file_type', 'assoc_type'], [
                UsageType::Abstract->value => ['submission_id'],
                UsageType::Jats->value => ['submission_id'],
                UsageType::Galley->value => ['submission_id', 'submission_file_id'],
                UsageType::SupplementaryFile->value => ['submission_id', 'submission_file_id'],
            ]),
        ];
    }

    public function counterColumns(): array
    {
        // The full text was opened.
        $isRequest = 'assoc_type in ('.UsageType::Galley->value.', '.UsageType::Jats->value.')';

        return [
            'metric_investigations' => 'count(*)',
            'metric_investigations_unique' => 'count(distinct '.self::VISITOR.')',
            'metric_requests' => "count(case when $isRequest then 1 end)",
            'metric_requests_unique' => "count(distinct case when $isRequest then ".self::VISITOR.' end)',
        ];
    }

    public function hasJats(): bool
    {
        return true;
    }
}
