<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\SubmissionFileUpdated;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** Changes what is said about a file. The other variant of a media file is described in the same way. */
final readonly class UpdateSubmissionFile
{
    public function __construct(private ActivityLog $log) {}

    /** @param array<string, mixed> $changes by attribute name; localized values are merged */
    public function handle(SubmissionFile $file, array $changes, ?User $actor): void
    {
        DB::transaction(function () use ($file, $changes, $actor) {
            $this->change($file, $changes, $actor);

            if ($file->variant_group_id !== null && $shared = Arr::only($changes, LinkMediaVariants::SHARED)) {
                foreach ($file->submission->files()->where('variant_group_id', $file->variant_group_id)->whereKeyNot($file->id)->get() as $variant) {
                    $this->change($variant, $shared, $actor);
                }
            }
        });
    }

    /** @param array<string, mixed> $changes */
    private function change(SubmissionFile $file, array $changes, ?User $actor): void
    {
        $file->patch($changes);

        if ($file->isDirty()) {
            $file->save();
            $this->log->recordFile($file, SubmissionLogEvent::FileEdited, $actor);
            SubmissionFileUpdated::dispatch($file, $actor);
        }
    }
}
