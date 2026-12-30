<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\User;

/** For the settings. Whoever begins a task finds the templates with the submission. */
final class EditorialTaskTemplatePolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function create(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function view(User $user, EditorialTaskTemplate $template): bool
    {
        return $user->can('manageSettings', $template->context);
    }

    public function update(User $user, EditorialTaskTemplate $template): bool
    {
        return $user->can('manageSettings', $template->context);
    }

    public function delete(User $user, EditorialTaskTemplate $template): bool
    {
        return $user->can('manageSettings', $template->context);
    }
}
