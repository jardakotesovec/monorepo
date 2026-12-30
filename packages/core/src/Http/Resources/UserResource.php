<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Concerns\DescribesPerson;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Support\CurrentContext;

/**
 * Somebody with a role in the context. Those who only look for people to work
 * with see less than those who manage users.
 *
 * @mixin User
 */
final class UserResource extends Resource
{
    use DescribesPerson;

    protected array $abilities = ['update', 'changeStatus', 'merge', 'receiveMerge', 'manageRoles', 'impersonate'];

    public function toArray(Request $request): array
    {
        return [
            ...Gate::allows('viewDetails', $this->resource) ? $this->details() : $this->summary(),
            ...Gate::allows('viewEditorialNotes', $this->resource) ? ['editorialNotes' => $this->gossip] : [],
            'roles' => $this->roles(),
            ...$this->can(),
        ];
    }

    private function details(): array
    {
        return [
            ...$this->person(),
            'isDisabled' => $this->disabled,
            'disabledReason' => $this->disabled_reason,
            'mustChangePassword' => (bool) $this->must_change_password,
            'registeredAt' => $this->date_registered->toIso8601String(),
            'emailConfirmedAt' => $this->date_validated?->toIso8601String(),
            'lastLoginAt' => $this->date_last_login?->toIso8601String(),
        ];
    }

    private function summary(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->resource->name(),
            ...Arr::only($this->person(), ['givenName', 'familyName', 'affiliation', 'orcid', 'interests', 'profileImageUrl']),
            'isDisabled' => $this->disabled,
        ];
    }

    /**
     * In this context, those that have ended as well.
     *
     * @return list<array<string, mixed>>
     */
    private function roles(): array
    {
        return $this->memberships
            ->filter(fn (UserGroupMembership $role) => $role->userGroup->context_id === app(CurrentContext::class)->id())
            ->map(fn (UserGroupMembership $role) => new UserRoleResource($role)->resolve())
            ->values()->all();
    }
}
