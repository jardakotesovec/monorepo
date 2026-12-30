<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\User;

/** An editor saved an announcement of a context and wants its readers to be told. */
final readonly class AnnouncementSent
{
    use Dispatchable, SerializesModels;

    public function __construct(public Announcement $announcement, public User $actor) {}
}
