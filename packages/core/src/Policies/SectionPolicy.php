<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\User;

final class SectionPolicy
{
    /** Whoever submits something has to choose one. */
    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('view', $context);
    }

    public function view(User $user, Section $section): bool
    {
        return $user->can('useEditorialTools', $section->context)
            || (! $section->is_inactive && $this->viewAny($user, $section->context));
    }

    public function create(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function update(User $user, Section $section): bool
    {
        return $this->create($user, $section->context);
    }

    public function delete(User $user, Section $section): bool
    {
        return $this->create($user, $section->context);
    }
}
