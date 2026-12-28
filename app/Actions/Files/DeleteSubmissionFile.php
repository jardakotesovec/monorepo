<?php

namespace App\Actions\Files;

use App\Activity\ActivityLog;
use App\Enums\SubmissionLogEvent;
use App\Events\SubmissionFileDeleted;
use App\Files\StoredFiles;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Models\VariantGroup;
use Illuminate\Support\Facades\DB;

/**
 * Deletes a file with its revisions, notes and dependent files. Copies in other
 * stages stay, and so do galleys, which are left without a file.
 */
final readonly class DeleteSubmissionFile
{
    public function __construct(
        private StoredFiles $stored,
        private SeparateSharedGalleys $separateGalleys,
        private ActivityLog $log,
    ) {}

    public function handle(SubmissionFile $file, ?User $actor): void
    {
        DB::transaction(function () use ($file, $actor) {
            $this->separateGalleys->handle($file);
            $file->dependentFiles()->get()->each(fn (SubmissionFile $dependent) => $this->handle(
                $dependent->setRelation('submission', $file->submission),
                $actor,
            ));
            $file->notes()->delete();
            $file->galleys()->update(['submission_file_id' => null]);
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
