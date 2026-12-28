<?php

namespace App\Events;

use App\Models\ReviewAssignment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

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
