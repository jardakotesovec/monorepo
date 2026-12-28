<?php

namespace App\Jobs;

use App\Enums\NotificationType;
use App\Mail\News\MessageToUser;
use App\Models\Journal;
use App\Notifications\Notifier;
use App\Queries\BulkEmailRecipients;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Queues a message for some of its recipients, except those who do not want such messages. */
final class SendBulkEmail implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $userGroupIds
     * @param  list<int>  $userIds
     */
    public function __construct(
        private readonly Journal $journal,
        private readonly array $userGroupIds,
        private readonly array $userIds,
        private readonly string $subject,
        private readonly string $body,
    ) {}

    public function handle(Notifier $notifier, BulkEmailRecipients $recipients): void
    {
        $notifier->send(
            NotificationType::MessageFromJournal,
            $this->journal,
            // Whoever has lost the role in the meantime gets nothing.
            $recipients->of($this->journal, $this->userGroupIds)->findMany($this->userIds),
            mail: fn () => new MessageToUser($this->journal)->written($this->subject, $this->body),
        );
    }
}
