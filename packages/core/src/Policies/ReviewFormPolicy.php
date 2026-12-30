<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\User;

/** Its questions belong to the form. */
final class ReviewFormPolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('useEditorialTools', $context);
    }

    public function view(User $user, ReviewForm $form): bool
    {
        return $this->viewAny($user, $form->context);
    }

    public function create(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function update(User $user, ReviewForm $form): bool
    {
        return $this->create($user, $form->context);
    }

    public function delete(User $user, ReviewForm $form): bool
    {
        return $this->create($user, $form->context);
    }
}
