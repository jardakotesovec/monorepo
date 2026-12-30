<?php

namespace Pkp\Core\Access;

use BackedEnum;
use Pkp\Core\Enums\Role;

/** What one user may do in one context. */
final readonly class ContextAccess
{
    /**
     * @param  list<Role>  $roles  active roles in the context
     * @param  list<int>  $userGroupIds  active user groups in the context
     * @param  list<BackedEnum>  $permissions
     */
    public function __construct(
        public bool $isSiteAdmin,
        public array $roles,
        public array $userGroupIds,
        private array $permissions,
    ) {}

    public function has(BackedEnum $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    /**
     * Prefer has(). Asking for a role is right only when the rule is about the
     * role itself, e.g. which dashboard somebody starts on.
     */
    public function hasRole(Role ...$roles): bool
    {
        return array_any($roles, fn (Role $role) => in_array($role, $this->roles, true));
    }

    /** @return list<BackedEnum> */
    public function permissions(): array
    {
        return $this->permissions;
    }
}
