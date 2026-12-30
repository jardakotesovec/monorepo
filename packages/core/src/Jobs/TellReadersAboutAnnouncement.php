<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Mail\News\AnnouncementPosted;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

/** Tells some of the readers about an announcement. */
final class TellReadersAboutAnnouncement implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    /** @param list<int> $userIds */
    public function __construct(private readonly Announcement $announcement, private readonly array $userIds, private readonly User $sender) {}

    public function handle(Notifier $notifier): void
    {
        $notifier->send(
            NotificationType::NewAnnouncement,
            $this->announcement->context,
            User::query()->findMany($this->userIds),
            $this->announcement,
            mail: fn () => new AnnouncementPosted($this->announcement)->sentBy($this->sender),
        );
    }
}
