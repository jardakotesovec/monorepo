<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\User;

final class GenrePolicy
{
    /** Whoever works with files has to choose one. Reviewers do in discussions and with their review. */
    public function viewAny(User $user, Context $context): bool
    {
        $access = $user->accessIn($context);

        return $access->isSiteAdmin || $access->hasRole(Role::Manager, Role::SectionEditor, Role::Assistant, Role::Author, Role::Reviewer);
    }

    public function view(User $user, Genre $genre): bool
    {
        return $this->viewAny($user, $genre->context);
    }

    public function create(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function update(User $user, Genre $genre): bool
    {
        return $this->create($user, $genre->context);
    }

    public function delete(User $user, Genre $genre): bool
    {
        return $this->create($user, $genre->context);
    }
}
