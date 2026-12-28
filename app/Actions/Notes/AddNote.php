<?php

namespace App\Actions\Notes;

use App\Activity\ActivityLog;
use App\Enums\SubmissionLogEvent;
use App\Models\Note;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Writes a note of the editorial team on a submission or on one of its files. Nobody is told. */
final readonly class AddNote
{
    public function __construct(private ActivityLog $log) {}

    public function handle(Submission|SubmissionFile $owner, User $author, string $text): Note
    {
        return DB::transaction(function () use ($owner, $author, $text) {
            $note = $owner->notes()->create(['user_id' => $author->id, 'contents' => $text, 'is_headnote' => false]);
            $this->log->record($owner, SubmissionLogEvent::NotePosted, $author);

            return $note->setRelation('user', $author)->setRelation('owner', $owner);
        });
    }
}
