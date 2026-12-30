<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\SubmissionFileChanging;
use Pkp\Core\Events\SubmissionFileDeleted;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\VariantGroup;

/**
 * Deletes a file with its revisions, notes and dependent files. Copies in other
 * stages stay, and so do galleys, which are left without a file.
 */
final readonly class DeleteSubmissionFile
{
    public function __construct(
        private StoredFiles $stored,
        private ActivityLog $log,
    ) {}

    public function handle(SubmissionFile $file, ?User $actor): void
    {
        DB::transaction(function () use ($file, $actor) {
            SubmissionFileChanging::dispatch($file, true);
            $file->dependentFiles()->get()->each(fn (SubmissionFile $dependent) => $this->handle(
                $dependent->setRelation('submission', $file->submission),
                $actor,
            ));
            $file->notes()->delete();
            // They would be deleted with it.
            $file->copies()->update(['source_submission_file_id' => null]);

            $storedIds = $file->revisions()->pluck('file_id')->push($file->file_id);
            $file->delete();
            $this->stored->deleteUnused($storedIds);

            // One file alone is no group.
            if ($file->variant_group_id !== null && $file->newQuery()->where('variant_group_id', $file->variant_group_id)->count() < 2) {
                VariantGroup::query()->whereKey($file->variant_group_id)->delete();
            }

            $this->log->recordFile($file, SubmissionLogEvent::FileDeleted, $actor);
            SubmissionFileDeleted::dispatch($file, $actor);
        });
    }
}
