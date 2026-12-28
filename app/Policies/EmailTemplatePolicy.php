<?php

namespace App\Policies;

use App\Models\EmailTemplate;
use App\Models\Journal;
use App\Models\User;

/** Which templates an editor may use is in EmailTemplateList. */
final class EmailTemplatePolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('useEditorialTools', $journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function update(User $user, EmailTemplate $template): bool
    {
        return $this->create($user, $template->journal);
    }

    /** For an installed text this means going back to it. */
    public function delete(User $user, EmailTemplate $template): bool
    {
        return $template->exists && $this->create($user, $template->journal);
    }
}
