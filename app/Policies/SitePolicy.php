<?php

namespace App\Policies;

use App\Models\User;

/** The installation as a whole belongs to its administrators. */
final class SitePolicy
{
    public function manage(User $user): bool
    {
        return $user->isSiteAdmin();
    }
}
