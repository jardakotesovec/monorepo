<?php

namespace App\Policies;

use App\Models\PublicationFormat;
use Pkp\Core\Models\User;

/** As the galleys of a journal: for the editorial team, in production. */
final class PublicationFormatPolicy
{
    public function update(User $user, PublicationFormat $format): bool
    {
        return $user->can('manageGalleys', $format->publication);
    }

    public function delete(User $user, PublicationFormat $format): bool
    {
        return $this->update($user, $format);
    }
}
