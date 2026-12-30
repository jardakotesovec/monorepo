<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Mail\News\MessageToUser;
use Pkp\Core\Models\Context;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Queries\BulkEmailRecipients;

/** Queues a message for some of its recipients, except those who do not want such messages. */
final class SendBulkEmail implements ShouldQueue
{
    use Queueable;

    /**
     * @param  list<int>  $userGroupIds
     * @param  list<int>  $userIds
     */
    public function __construct(
        private readonly Context $context,
        private readonly array $userGroupIds,
        private readonly array $userIds,
        private readonly string $subject,
        private readonly string $body,
    ) {}

    public function handle(Notifier $notifier, BulkEmailRecipients $recipients): void
    {
        $notifier->send(
            NotificationType::MessageFromContext,
            $this->context,
            // Whoever has lost the role in the meantime gets nothing.
            $recipients->of($this->context, $this->userGroupIds)->findMany($this->userIds),
            mail: fn () => new MessageToUser($this->context)->written($this->subject, $this->body),
        );
    }
}
