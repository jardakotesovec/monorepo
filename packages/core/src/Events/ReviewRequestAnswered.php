<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;

/** The reviewer has accepted or declined, or an editor has noted the answer for them. See `declined` of the review. */
final readonly class ReviewRequestAnswered
{
    use Dispatchable, SerializesModels;

    /**
     * @param  User|null  $actor  null if the system did it
     * @param  array{subject: string, body: string}|null  $message  what the reviewer wrote to the editors
     */
    public function __construct(public ReviewAssignment $review, public ?User $actor, public ?array $message = null) {}
}
