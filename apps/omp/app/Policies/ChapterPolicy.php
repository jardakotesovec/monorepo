<?php

namespace App\Policies;

use App\Models\Chapter;
use Pkp\Core\Models\User;

/** Chapters are changed by whoever changes the rest of the version, the authors of a draft included. */
final class ChapterPolicy
{
    public function update(User $user, Chapter $chapter): bool
    {
        return $user->can('update', $chapter->publication);
    }

    public function delete(User $user, Chapter $chapter): bool
    {
        return $this->update($user, $chapter);
    }
}
