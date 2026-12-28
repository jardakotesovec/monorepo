<?php

namespace App\Actions\Files;

use App\Activity\ActivityLog;
use App\Enums\FileStage;
use App\Enums\SubmissionLogEvent;
use App\Events\SubmissionFileAdded;
use App\Models\Galley;
use App\Models\Model;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\StoredFile;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Gives a submission a file that is on the disk already. For uploads see AddSubmissionFile. */
final readonly class CreateSubmissionFile
{
    public function __construct(private ActivityLog $log) {}

    /**
     * @param  array<string, mixed>  $attributes  `name` is required
     * @param  Model|null  $owner  what the file is attached to, see FileStage::ownerClass()
     */
    public function handle(Submission $submission, StoredFile $stored, FileStage $stage, ?User $actor, array $attributes, ?Model $owner = null): SubmissionFile
    {
        if ($owner?->getMorphClass() !== ($stage->ownerClass() ? (new ($stage->ownerClass()))->getMorphClass() : null)) {
            throw new InvalidArgumentException("A file of the stage $stage->name cannot be attached to ".($owner === null ? 'nothing.' : $owner::class.'.'));
        }

        return DB::transaction(function () use ($submission, $stored, $stage, $actor, $attributes, $owner) {
            $file = $submission->files()->make($attributes);
            $file->fill(['file_id' => $stored->id, 'file_stage' => $stage]);
            $file->owner()->associate($owner);
            $file->save();

            $round = $owner instanceof ReviewAssignment ? $owner->reviewRound : $owner;

            if ($round instanceof ReviewRound) {
                $file->reviewRounds()->attach($round, ['submission_id' => $submission->id, 'stage_id' => $round->stage_id]);
            }

            if ($owner instanceof Galley) {
                $owner->update(['submission_file_id' => $file->id, 'remote_url' => null]);
            }

            $this->log->recordFile($file, SubmissionLogEvent::FileUploaded, $actor);
            SubmissionFileAdded::dispatch($file, $actor);

            return $file;
        });
    }
}
