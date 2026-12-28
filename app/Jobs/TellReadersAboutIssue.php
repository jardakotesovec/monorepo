<?php

namespace App\Jobs;

use App\Enums\NotificationType;
use App\Mail\News\IssuePublished;
use App\Models\Issue;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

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
            NotificationType::IssuePublished,
            $this->issue->journal,
            User::query()->findMany($this->userIds),
            $this->issue,
            mail: fn () => new IssuePublished($this->issue)->sentBy($this->sender),
        );
    }
}
