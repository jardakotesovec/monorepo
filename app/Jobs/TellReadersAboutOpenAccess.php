<?php

namespace App\Jobs;

use App\Enums\NotificationType;
use App\Mail\News\IssueOpenToRead;
use App\Models\Issue;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tells some of the readers that an issue is open to everybody now. */
final class TellReadersAboutOpenAccess implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    /** @param list<int> $userIds */
    public function __construct(private readonly Issue $issue, private readonly array $userIds) {}

    public function handle(Notifier $notifier): void
    {
        $issue = $this->issue->loadMissing('journal');

        if ($issue->published) {
            $notifier->send(NotificationType::OpenAccess, $issue->journal, User::query()->findMany($this->userIds), $issue, mail: fn () => new IssueOpenToRead($issue));
        }
    }
}
