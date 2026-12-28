<?php

namespace App\Events;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** An editor saved an announcement of a journal and wants its readers to be told. */
final readonly class AnnouncementSent
{
    use Dispatchable, SerializesModels;

    public function __construct(public Announcement $announcement, public User $actor) {}
}
