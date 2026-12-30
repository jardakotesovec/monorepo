<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\UserGroupMembership;

/** A manager decided whether a user is listed in public with this role. */
final readonly class MastheadVisibilityChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(public UserGroupMembership $membership) {}
}
