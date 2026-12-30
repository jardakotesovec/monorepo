<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\User;

/** The installation as a whole belongs to its administrators. */
final class SitePolicy
{
    public function manage(User $user): bool
    {
        return $user->isSiteAdmin();
    }
}
