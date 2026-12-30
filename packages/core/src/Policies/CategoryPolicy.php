<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

final class CategoryPolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('useEditorialTools', $context);
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user, $category->context);
    }

    public function create(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function update(User $user, Category $category): bool
    {
        return $this->create($user, $category->context);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->create($user, $category->context);
    }
}
