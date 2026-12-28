<?php

namespace App\Actions\Journals;

use App\Actions\Submissions\EraseSubmissions;
use App\Events\JournalDeleting;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Issue;
use App\Models\IssueGalley;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Site;
use App\Support\AssocType;
use App\Support\CurrentJournal;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a journal with all it contains: submissions, issues, roles, settings,
 * statistics and files. User accounts stay, and so do the notes for OAI that
 * its articles are gone. It can take minutes, so run it through the job.
 *
 * Foreign keys delete most of it. Here is what they do not reach: what belongs
 * to its owner through assoc_type and assoc_id, what has to go in a certain
 * order, and the files.
 */
final readonly class DeleteJournal
{
    public function __construct(private CurrentJournal $current, private EraseSubmissions $eraseSubmissions, private FilesystemManager $files) {}

    public function handle(Journal $journal): void
    {
        DB::transaction(function () use ($journal) {
            $this->current->run($journal, fn () => JournalDeleting::dispatch($journal));

            $this->deleteOwned($journal);
            $this->deleteSubmissions($journal);

            $journal->reviewForms()->toBase()->delete();
            $journal->announcements()->toBase()->delete();
            $journal->contributorRoles()->toBase()->delete();
            $this->removeFromSite($journal);

            $journal->delete();
        });

        $this->files->disk('local')->deleteDirectory("journals/$journal->id");
        $this->files->disk('local')->deleteDirectory("contexts/$journal->id");
        $this->files->disk('public')->deleteDirectory("journals/$journal->id");
    }

    private function deleteOwned(Journal $journal): void
    {
        $types = array_flip(AssocType::MODELS);

        foreach (EraseSubmissions::OWNED_BY_ANYTHING as $table) {
            foreach ($this->owners($journal) as $class => $ids) {
                DB::table($table)->where('assoc_type', $types[$class])->whereIn('assoc_id', $ids)->delete();
            }
        }
    }

    /** @return array<class-string, Builder|list<int>> the ids of everything in the journal that can own something, without the submissions */
    private function owners(Journal $journal): array
    {
        $issues = DB::table('issues')->where('journal_id', $journal->id)->select('issue_id');
        $journalType = $journal->getMorphClass();

        return [
            Journal::class => [$journal->id],
            Issue::class => $issues,
            IssueGalley::class => DB::table('issue_galleys')->whereIn('issue_id', $issues)->select('galley_id'),
            Section::class => DB::table('sections')->where('journal_id', $journal->id)->select('section_id'),
            Category::class => DB::table('categories')->where('context_id', $journal->id)->select('category_id'),
            Announcement::class => DB::table('announcements')->where('assoc_type', $journalType)->where('assoc_id', $journal->id)->select('announcement_id'),
        ];
    }

    private function deleteSubmissions(Journal $journal): void
    {
        $submissions = DB::table('submissions')->where('context_id', $journal->id)->select('submission_id');
        $fileIds = DB::table('submission_file_revisions as revisions')
            ->join('submission_files as files', 'files.submission_file_id', '=', 'revisions.submission_file_id')
            ->whereIn('files.submission_id', $submissions)
            ->distinct()->pluck('revisions.file_id');

        $this->eraseSubmissions->handle($submissions);

        // The contents of the files. Nothing refers to them any more.
        $fileIds->chunk(1000)->each(fn ($ids) => DB::table('files')->whereIn('file_id', $ids)->delete());
    }

    private function removeFromSite(Journal $journal): void
    {
        $site = Site::current();
        $site->fill(['enable_bulk_emails' => array_diff($site->enable_bulk_emails, [$journal->id])])->save();
    }
}
