<?php

namespace App\Actions\Files;

use App\Activity\ActivityLog;
use App\Enums\SubmissionLogEvent;
use App\Events\SubmissionFileUpdated;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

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
