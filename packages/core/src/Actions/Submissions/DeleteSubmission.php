<?php

namespace Pkp\Core\Actions\Submissions;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\SubmissionDeleted;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFileRevision;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\CoverImages;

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
            $covers->unique('uploadName')->each(fn (array $cover) => $this->covers->deleteFile($submission->context, $cover));

            SubmissionDeleted::dispatch($submission, $actor);
        });
    }
}
