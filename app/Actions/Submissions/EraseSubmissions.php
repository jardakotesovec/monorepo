<?php

namespace App\Actions\Submissions;

use App\Models\EditorialTask;
use App\Models\Galley;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\UserComment;
use App\Models\UserCommentReport;
use App\Support\AssocType;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Removes submissions from the database, one or all of a journal. The part that
 * DeleteSubmission and DeleteJournal have in common.
 *
 * Foreign keys delete most of it. Here is what they do not reach: what belongs
 * to its owner through assoc_type and assoc_id, and what has to go in a certain
 * order. The files on the disk are left to the caller.
 */
final readonly class EraseSubmissions
{
    /** Tables whose rows belong to anything. */
    public const array OWNED_BY_ANYTHING = ['notes', 'notifications', 'event_log', 'email_log', 'controlled_vocabs'];

    /** @param Builder $submissions selects `submission_id` from the table submissions */
    public function handle(Builder $submissions): void
    {
        $types = array_flip(AssocType::MODELS);

        foreach ($this->owners($submissions) as $class => $ids) {
            foreach (self::OWNED_BY_ANYTHING as $table) {
                DB::table($table)->where('assoc_type', $types[$class])->whereIn('assoc_id', $ids)->delete();
            }
        }

        // After what the tasks own themselves.
        DB::table('edit_tasks')->where('assoc_type', $types[Submission::class])->whereIn('assoc_id', $submissions)->delete();
        DB::table('review_assignments')->whereIn('submission_id', $submissions)->delete();
        DB::table('review_rounds')->whereIn('submission_id', $submissions)->delete();
        DB::table('publication_galleys')->whereIn('publication_id', $this->publications($submissions))->delete();
        $submissions->clone()->update(['current_publication_id' => null]);
        $submissions->clone()->delete();
    }

    /** @return array<class-string, Builder> the ids of everything in the submissions that can own something */
    private function owners(Builder $submissions): array
    {
        $publications = $this->publications($submissions);

        return [
            Submission::class => $submissions,
            Publication::class => $publications,
            SubmissionFile::class => DB::table('submission_files')->whereIn('submission_id', $submissions)->select('submission_file_id'),
            Galley::class => DB::table('publication_galleys')->whereIn('publication_id', $publications)->select('galley_id'),
            ReviewRound::class => DB::table('review_rounds')->whereIn('submission_id', $submissions)->select('review_round_id'),
            ReviewAssignment::class => DB::table('review_assignments')->whereIn('submission_id', $submissions)->select('review_id'),
            EditorialTask::class => DB::table('edit_tasks')
                ->where('assoc_type', (new Submission)->getMorphClass())
                ->whereIn('assoc_id', $submissions)
                ->select('edit_task_id'),
            UserComment::class => DB::table('user_comments')->whereIn('publication_id', $publications)->select('user_comment_id'),
            UserCommentReport::class => DB::table('user_comment_reports')
                ->whereIn('user_comment_id', DB::table('user_comments')->whereIn('publication_id', $publications)->select('user_comment_id'))
                ->select('user_comment_report_id'),
        ];
    }

    private function publications(Builder $submissions): Builder
    {
        return DB::table('publications')->whereIn('submission_id', $submissions)->select('publication_id');
    }
}
