<?php

namespace Pkp\Core\Actions\Notes;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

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
