<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Queries\Masthead;
use Pkp\Core\Queries\MastheadMember;
use Pkp\Core\Queries\MastheadRole;

/** The editors of the context as readers see them. The order of the roles is a setting of the context. */
final readonly class MastheadController
{
    public function __construct(private Masthead $masthead) {}

    /** Those of now, and the reviewers of last year if the context thanks them there. */
    public function show(Context $context): JsonResponse
    {
        $this->ensureEnabled($context);
        $year = now()->year - 1;

        return response()->json(['data' => [
            'roles' => $this->roles($this->masthead->current($context)),
            'reviewers' => $context->enable_enrollment_masthead_reviewers ? [
                'year' => $year,
                'people' => $this->masthead->reviewers($context, $year)->map($this->person(...)),
            ] : null,
        ]]);
    }

    /** Those of earlier times. */
    public function history(Context $context): JsonResponse
    {
        $this->ensureEnabled($context);

        return response()->json(['data' => ['roles' => $this->roles($this->masthead->history($context))]]);
    }

    private function ensureEnabled(Context $context): void
    {
        abort_unless($context->enable_enrollment_masthead, 404);
    }

    /**
     * @param  Collection<int, MastheadRole>  $roles
     * @return list<array<string, mixed>>
     */
    private function roles(Collection $roles): array
    {
        return array_values($roles->map(fn (MastheadRole $role) => [
            'userGroupId' => $role->userGroup->id,
            'name' => $role->userGroup->name,
            'namePlural' => $role->userGroup->name_plural,
            'members' => $role->members->map(fn (MastheadMember $member) => [
                ...$this->person($member->user),
                'periods' => $member->periods->map(fn (UserGroupMembership $period) => [
                    'from' => $period->date_start?->year,
                    'until' => $period->date_end?->year,
                ]),
            ]),
        ])->all());
    }

    /** @return array<string, mixed> only what is for everybody */
    private function person(User $user): array
    {
        return [
            'name' => $user->name(),
            'affiliation' => $user->affiliation,
            'orcid' => $user->is_orcid_verified ? $user->orcid : null,
        ];
    }
}
