<?php

namespace App\Jobs;

use App\Enums\NotificationType;
use App\Mail\News\AnnouncementPosted;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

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
            $this->announcement->journal,
            User::query()->findMany($this->userIds),
            $this->announcement,
            mail: fn () => new AnnouncementPosted($this->announcement)->sentBy($this->sender),
        );
    }
}
