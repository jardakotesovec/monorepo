<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\SubmissionFileAdded;
use Pkp\Core\Files\OwnsOneFile;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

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

            if ($owner instanceof OwnsOneFile) {
                $owner->takeFile($file);
            }

            $this->log->recordFile($file, SubmissionLogEvent::FileUploaded, $actor);
            SubmissionFileAdded::dispatch($file, $actor);

            return $file;
        });
    }
}
