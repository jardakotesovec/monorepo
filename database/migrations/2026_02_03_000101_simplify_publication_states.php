<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** IssueAssignment */
    private const int NO_ISSUE = 1;

    private const int BEFORE_ISSUE = 2;

    private const int WITH_ISSUE = 3;

    private const int PUBLISHED_ISSUE = 4;

    public function up(): void
    {
        // What an editor chose for a version that is not online was a status of its own: 6 "ready to
        // publish", 7 "ready to schedule". Now it is the setting issueAssignment of a queued version.
        DB::table('publications')
            ->leftJoin('issues', 'issues.issue_id', '=', 'publications.issue_id')
            ->whereIn('publications.status', [6, 7])
            ->select('publications.publication_id', 'publications.status', 'publications.issue_id', 'issues.published')
            ->chunkById(500, fn ($publications) => DB::table('publication_settings')->upsert(
                $publications->map(fn (object $publication) => [
                    'publication_id' => $publication->publication_id,
                    'locale' => '',
                    'setting_name' => 'issueAssignment',
                    'setting_value' => (string) match (true) {
                        $publication->issue_id === null => self::NO_ISSUE,
                        (bool) $publication->published => self::PUBLISHED_ISSUE,
                        (int) $publication->status === 6 => self::BEFORE_ISSUE,
                        default => self::WITH_ISSUE,
                    },
                ])->all(),
                ['publication_id', 'locale', 'setting_name'],
                ['setting_value'],
            ), 'publications.publication_id', 'publication_id');

        DB::table('publications')->whereIn('status', [6, 7])->update(['status' => 1]);

        // A draft has not been submitted. It had the day on which it was started.
        DB::table('submissions')->where('submission_progress', '<>', '')->whereNotNull('date_submitted')->update(['date_submitted' => null]);
    }
};
