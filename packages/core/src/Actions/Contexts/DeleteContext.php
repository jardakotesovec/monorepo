<?php

namespace Pkp\Core\Actions\Contexts;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Submissions\EraseSubmissions;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Events\ContextDeleting;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;

/**
 * Deletes a context with all it contains: submissions, roles, settings,
 * statistics and files. User accounts stay, and so do the notes for OAI that
 * its works are gone. It can take minutes, so run it through the job.
 *
 * Foreign keys delete most of it. Here is what they do not reach: what belongs
 * to its owner through assoc_type and assoc_id, what has to go in a certain
 * order, and the files. What only one application has listens to ContextDeleting.
 */
final readonly class DeleteContext
{
    public function __construct(
        private CurrentContext $current,
        private EraseSubmissions $eraseSubmissions,
        private FilesystemManager $files,
        private ApplicationDefinition $application,
    ) {}

    public function handle(Context $context): void
    {
        DB::transaction(function () use ($context) {
            $this->current->run($context, fn () => ContextDeleting::dispatch($context));

            $this->deleteOwned($context);
            $this->deleteSubmissions($context);

            $context->reviewForms()->toBase()->delete();
            $context->announcements()->toBase()->delete();
            $context->contributorRoles()->toBase()->delete();
            $this->removeFromSite($context);

            $context->delete();
        });

        $directory = $this->application->context()->directory;
        $this->files->disk('local')->deleteDirectory("$directory/$context->id");
        $this->files->disk('local')->deleteDirectory("contexts/$context->id");
        $this->files->disk('public')->deleteDirectory("$directory/$context->id");
    }

    private function deleteOwned(Context $context): void
    {
        foreach ($this->owners($context) as $class => $ids) {
            EraseSubmissions::deleteOwned($class, $ids);
        }
    }

    /** @return array<class-string, Builder|list<int>> the ids of everything in the context that can own something, without the submissions */
    private function owners(Context $context): array
    {
        $contextType = $context->getMorphClass();

        return [
            Context::class => [$context->id],
            Section::class => $context->sections()->toBase()->select(Section::keyName()),
            Category::class => DB::table('categories')->where('context_id', $context->id)->select('category_id'),
            Announcement::class => DB::table('announcements')->where('assoc_type', $contextType)->where('assoc_id', $context->id)->select('announcement_id'),
        ];
    }

    private function deleteSubmissions(Context $context): void
    {
        $submissions = DB::table('submissions')->where('context_id', $context->id)->select('submission_id');
        $fileIds = DB::table('submission_file_revisions as revisions')
            ->join('submission_files as files', 'files.submission_file_id', '=', 'revisions.submission_file_id')
            ->whereIn('files.submission_id', $submissions)
            ->distinct()->pluck('revisions.file_id');

        $this->eraseSubmissions->handle($submissions);

        // The contents of the files. Nothing refers to them any more.
        $fileIds->chunk(1000)->each(fn ($ids) => DB::table('files')->whereIn('file_id', $ids)->delete());
    }

    private function removeFromSite(Context $context): void
    {
        $site = Site::current();
        $site->fill(['enable_bulk_emails' => array_diff($site->enable_bulk_emails, [$context->id])])->save();
    }
}
