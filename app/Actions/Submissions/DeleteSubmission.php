<?php

namespace App\Actions\Submissions;

use App\Actions\Concerns\LocksSubmission;
use App\Enums\PublicationStatus;
use App\Events\SubmissionDeleted;
use App\Exceptions\StateConflict;
use App\Files\StoredFiles;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\SubmissionFileRevision;
use App\Models\User;
use App\Publications\CoverImages;
use Illuminate\Support\Facades\DB;

/** Deletes a submission with everything that belongs to it, also what others wrote about it. */
final readonly class DeleteSubmission
{
    use LocksSubmission;

    public function __construct(private EraseSubmissions $erase, private CoverImages $covers, private StoredFiles $files) {}

    public function handle(Submission $submission, ?User $actor): void
    {
        DB::transaction(function () use ($submission, $actor) {
            $this->lock($submission);

            // Others may have cited it.
            if ($submission->publications()->whereIn('status', [PublicationStatus::Published, PublicationStatus::Scheduled])->exists()) {
                throw new StateConflict('unpublish_first', __('editor.submission.workflowDecision.published'));
            }

            $fileIds = SubmissionFileRevision::query()
                ->whereIn('submission_file_id', $submission->files()->select('submission_file_id'))
                ->pluck('file_id')->concat($submission->files()->pluck('file_id'))->unique();
            $covers = $submission->publications()->get()->flatMap(fn (Publication $publication) => $publication->cover_image->all());

            $this->erase->handle(DB::table('submissions')->where('submission_id', $submission->id)->select('submission_id'));
            $submission->exists = false;

            $this->files->deleteUnused($fileIds);
            $covers->unique('uploadName')->each(fn (array $cover) => $this->covers->deleteFile($submission->journal, $cover));

            SubmissionDeleted::dispatch($submission, $actor);
        });
    }
}
