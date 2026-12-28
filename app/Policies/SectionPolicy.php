<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\Section;
use App\Models\User;

final class SectionPolicy
{
    /** Whoever submits something has to choose one. */
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('view', $journal);
    }

    public function view(User $user, Section $section): bool
    {
        return $user->can('useEditorialTools', $section->journal)
            || (! $section->is_inactive && $this->viewAny($user, $section->journal));
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function update(User $user, Section $section): bool
    {
        return $this->create($user, $section->journal);
    }

    public function delete(User $user, Section $section): bool
    {
        return $this->create($user, $section->journal);
    }
}
