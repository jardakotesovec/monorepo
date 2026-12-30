<?php

namespace App\Jobs;

use App\Enums\JournalNotification;
use App\Mail\News\IssuePublished;
use App\Models\Issue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

/** Tells some of the readers that a new issue is out. */
final class TellReadersAboutIssue implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    /** @param list<int> $userIds */
    public function __construct(private readonly Issue $issue, private readonly array $userIds, private readonly ?User $sender) {}

    public function handle(Notifier $notifier): void
    {
        // It can be offline again by now.
        if (! $this->issue->published) {
            return;
        }

        $notifier->send(
            JournalNotification::IssuePublished,
            $this->issue->context,
            User::query()->findMany($this->userIds),
            $this->issue,
            mail: fn () => new IssuePublished($this->issue)->sentBy($this->sender),
        );
    }
}
