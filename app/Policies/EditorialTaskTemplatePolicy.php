<?php

namespace App\Policies;

use App\Models\EditorialTaskTemplate;
use App\Models\Journal;
use App\Models\User;

/** For the settings. Whoever begins a task finds the templates with the submission. */
final class EditorialTaskTemplatePolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function view(User $user, EditorialTaskTemplate $template): bool
    {
        return $user->can('manageSettings', $template->journal);
    }

    public function update(User $user, EditorialTaskTemplate $template): bool
    {
        return $user->can('manageSettings', $template->journal);
    }

    public function delete(User $user, EditorialTaskTemplate $template): bool
    {
        return $user->can('manageSettings', $template->journal);
    }
}
