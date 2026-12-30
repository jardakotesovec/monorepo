<?php

namespace Pkp\Core\Actions\Participants;

use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Submissions\SubmissionNeedsEditor;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

/** Asks the managers to find an editor for a submission that has none. */
final readonly class AskForEditor
{
    public function __construct(private Notifier $notifier) {}

    public function handle(Submission $submission): void
    {
        $managers = User::query()->inRole($submission->context, Role::Manager)->get();

        $this->notifier->send(NotificationType::EditorAssignmentRequired, $submission->context, $managers, $submission,
            mail: fn () => new SubmissionNeedsEditor($submission));
    }
}
