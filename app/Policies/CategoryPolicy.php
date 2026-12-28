<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\Journal;
use App\Models\User;

final class CategoryPolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('useEditorialTools', $journal);
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user, $category->journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function update(User $user, Category $category): bool
    {
        return $this->create($user, $category->journal);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->create($user, $category->journal);
    }
}
