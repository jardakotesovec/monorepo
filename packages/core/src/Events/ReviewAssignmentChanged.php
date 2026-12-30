<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;

/** Anything else about a review that others may depend on: dates, form, text, visibility, confirmed by an editor or not. Compare with isConfirmedByEditor(). */
final readonly class ReviewAssignmentChanged
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public ReviewAssignment $review, public ?User $actor) {}
}
