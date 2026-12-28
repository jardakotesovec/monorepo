<?php

namespace App\Actions\Files;

use App\Activity\ActivityLog;
use App\Enums\SubmissionLogEvent;
use App\Events\SubmissionFileRevised;
use App\Files\StoredFiles;
use App\Models\SubmissionFile;
use App\Models\TemporaryFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Puts a new file in the place of the present one, which stays in the history. */
final readonly class ReviseSubmissionFile
{
    public function __construct(
        private StoredFiles $stored,
        private SeparateSharedGalleys $separateGalleys,
        private ActivityLog $log,
    ) {}

    /** @param array<string, mixed> $changes the file takes the name of the upload if there is no `name` */
    public function handle(SubmissionFile $file, TemporaryFile $upload, ?User $actor, array $changes = []): void
    {
        DB::transaction(function () use ($file, $upload, $actor, $changes) {
            $this->separateGalleys->handle($file);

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
