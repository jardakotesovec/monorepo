<?php

namespace App\Actions\Participants;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Mail\Submissions\SubmissionNeedsEditor;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\Notifier;

/** Asks the managers to find an editor for a submission that has none. */
final readonly class AskForEditor
{
    public function __construct(private Notifier $notifier) {}

    public function handle(Submission $submission): void
    {
        $managers = User::query()->inRole($submission->journal, Role::Manager)->get();

        $this->notifier->send(NotificationType::EditorAssignmentRequired, $submission->journal, $managers, $submission,
            mail: fn () => new SubmissionNeedsEditor($submission));
    }
}
