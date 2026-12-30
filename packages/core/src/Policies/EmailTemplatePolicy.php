<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\User;

/** Which templates an editor may use is in EmailTemplateList. */
final class EmailTemplatePolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('useEditorialTools', $context);
    }

    public function create(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function update(User $user, EmailTemplate $template): bool
    {
        return $this->create($user, $template->context);
    }

    /** For an installed text this means going back to it. */
    public function delete(User $user, EmailTemplate $template): bool
    {
        return $template->exists && $this->create($user, $template->context);
    }
}
