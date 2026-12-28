<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Genre;
use App\Models\Journal;
use App\Models\User;

final class GenrePolicy
{
    /** Whoever works with files has to choose one. Reviewers do in discussions and with their review. */
    public function viewAny(User $user, Journal $journal): bool
    {
        $access = $user->accessIn($journal);

        return $access->isSiteAdmin || $access->hasRole(Role::Manager, Role::SectionEditor, Role::Assistant, Role::Author, Role::Reviewer);
    }

    public function view(User $user, Genre $genre): bool
    {
        return $this->viewAny($user, $genre->journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function update(User $user, Genre $genre): bool
    {
        return $this->create($user, $genre->journal);
    }

    public function delete(User $user, Genre $genre): bool
    {
        return $this->create($user, $genre->journal);
    }
}
