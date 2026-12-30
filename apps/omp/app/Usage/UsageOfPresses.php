<?php

namespace App\Usage;

use App\Enums\UsageType;
use Pkp\Core\Usage\DailyTable;
use Pkp\Core\Usage\UsageTables;

/** Readers open the home page and the catalog of a press, its series, its books, and chapters of them. */
final class UsageOfPresses implements UsageTables
{
    public function references(): array
    {
        return [
            'context_id' => ['presses', 'press_id'],
            'series_id' => ['series', 'series_id'],
            'submission_id' => ['submissions', 'submission_id'],
            'chapter_id' => ['submission_chapters', 'chapter_id'],
            'representation_id' => ['publication_formats', 'publication_format_id'],
            'submission_file_id' => ['submission_files', 'submission_file_id'],
        ];
    }

    public function daily(): array
    {
        return [
            new DailyTable('metrics_context', ['context_id'], [UsageType::Homepage->value => []]),
            new DailyTable('metrics_series', ['context_id', 'series_id'], [UsageType::Series->value => ['series_id']]),
            new DailyTable('metrics_submission', ['context_id', 'submission_id', 'chapter_id', 'representation_id', 'submission_file_id', 'file_type', 'assoc_type'], [
                UsageType::Book->value => ['submission_id'],
                UsageType::Chapter->value => ['submission_id', 'chapter_id'],
                UsageType::File->value => ['submission_id', 'submission_file_id'],
                UsageType::FurtherFile->value => ['submission_id', 'submission_file_id'],
            ]),
        ];
    }

    /** The whole book and its chapters are items of their own. The title is both together: whoever reads two chapters has read one title. */
    public function counterColumns(): array
    {
        $visitor = self::VISITOR;
        $ofChapter = "concat(chapter_id, '-', $visitor)";
        $isRequest = 'assoc_type = '.UsageType::File->value;

        return [
            'metric_book_investigations' => 'count(case when chapter_id is null then 1 end)',
            'metric_book_investigations_unique' => "count(distinct case when chapter_id is null then $visitor end)",
            'metric_book_requests' => "count(case when chapter_id is null and $isRequest then 1 end)",
            'metric_book_requests_unique' => "count(distinct case when chapter_id is null and $isRequest then $visitor end)",
            'metric_chapter_investigations' => 'count(chapter_id)',
            'metric_chapter_investigations_unique' => "count(distinct case when chapter_id is not null then $ofChapter end)",
            'metric_chapter_requests' => "count(case when chapter_id is not null and $isRequest then 1 end)",
            'metric_chapter_requests_unique' => "count(distinct case when chapter_id is not null and $isRequest then $ofChapter end)",
            'metric_title_investigations_unique' => "count(distinct $visitor)",
            'metric_title_requests_unique' => "count(distinct case when $isRequest then $visitor end)",
        ];
    }

    public function hasJats(): bool
    {
        return false;
    }
}
