<?php

namespace App\Jobs;

use App\Enums\JournalNotification;
use App\Mail\News\IssueOpenToRead;
use App\Models\Issue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

/** Tells some of the readers that an issue is open to everybody now. */
final class TellReadersAboutOpenAccess implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    /** @param list<int> $userIds */
    public function __construct(private readonly Issue $issue, private readonly array $userIds) {}

    public function handle(Notifier $notifier): void
    {
        $issue = $this->issue->loadMissing('context');

        if ($issue->published) {
            $notifier->send(JournalNotification::OpenAccess, $issue->context, User::query()->findMany($this->userIds), $issue, mail: fn () => new IssueOpenToRead($issue));
        }
    }
}
