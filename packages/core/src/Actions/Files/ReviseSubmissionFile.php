<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\SubmissionFileChanging;
use Pkp\Core\Events\SubmissionFileRevised;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

/** Puts a new file in the place of the present one, which stays in the history. */
final readonly class ReviseSubmissionFile
{
    public function __construct(
        private StoredFiles $stored,
        private ActivityLog $log,
    ) {}

    /** @param array<string, mixed> $changes the file takes the name of the upload if there is no `name` */
    public function handle(SubmissionFile $file, TemporaryFile $upload, ?User $actor, array $changes = []): void
    {
        DB::transaction(function () use ($file, $upload, $actor, $changes) {
            SubmissionFileChanging::dispatch($file, false);

            $file->patch([
                ...$changes,
                'name' => [$file->submission->locale => $upload->original_file_name, ...$changes['name'] ?? []],
                'file_id' => $this->stored->add($upload, $file->submission)->id,
                'uploader_user_id' => $actor?->id,
            ])->save();
            $file->unsetRelation('file');

            $this->log->recordFile($file, SubmissionLogEvent::FileRevised, $actor);
            SubmissionFileRevised::dispatch($file, $actor);
        });
    }
}
