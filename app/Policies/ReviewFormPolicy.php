<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\ReviewForm;
use App\Models\User;

/** Its questions belong to the form. */
final class ReviewFormPolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('useEditorialTools', $journal);
    }

    public function view(User $user, ReviewForm $form): bool
    {
        return $this->viewAny($user, $form->journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function update(User $user, ReviewForm $form): bool
    {
        return $this->create($user, $form->journal);
    }

    public function delete(User $user, ReviewForm $form): bool
    {
        return $this->create($user, $form->journal);
    }
}
