<?php

namespace App\Actions\Issues;

use App\Events\IssueDeleted;
use App\Models\Issue;
use App\Models\IssueFile;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Deletes an issue with its files. Its articles go back to where they can be put into another issue. */
final readonly class DeleteIssue
{
    public function __construct(
        #[Storage('local')] private Filesystem $disk,
        private PublicFiles $publicFiles,
        private RemoveFromIssue $removeFromIssue,
        private ReplaceCurrentIssue $replaceCurrentIssue,
    ) {}

    public function handle(Issue $issue, ?User $actor): void
    {
        DB::transaction(function () use ($issue, $actor) {
            // Nothing is put into it from now on, see PublishArticle.
            Issue::lockRow($issue->id);
            $this->replaceCurrentIssue->handle($issue);

            $issue->publications()->with('submission')->orderBy('publication_id')->get()
                ->each(fn (Publication $publication) => $this->removeFromIssue->handle($publication->setRelation('issue', $issue), $actor));

            foreach (array_keys($issue->cover_image->all()) as $locale) {
                $this->publicFiles->delete($issue->context, $issue->cover($locale));
            }

            $paths = $issue->files()->get()->map(fn (IssueFile $file) => $file->setRelation('issue', $issue)->path())->all();
            DB::afterCommit(fn () => $this->disk->delete($paths));

            $issue->notifications()->delete();
            $issue->delete();
            IssueDeleted::dispatch($issue, $actor);
        });
    }
}
