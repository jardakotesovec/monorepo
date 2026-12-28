<?php

namespace App\Http\Controllers\Api;

use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroupMembership;
use App\Queries\Masthead;
use App\Queries\MastheadMember;
use App\Queries\MastheadRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

/** The editors of the journal as readers see them. The order of the roles is a setting of the journal. */
final readonly class MastheadController
{
    public function __construct(private Masthead $masthead) {}

    /** Those of now, and the reviewers of last year if the journal thanks them there. */
    public function show(Journal $journal): JsonResponse
    {
        $this->ensureEnabled($journal);
        $year = now()->year - 1;

        return response()->json(['data' => [
            'roles' => $this->roles($this->masthead->current($journal)),
            'reviewers' => $journal->enable_enrollment_masthead_reviewers ? [
                'year' => $year,
                'people' => $this->masthead->reviewers($journal, $year)->map($this->person(...)),
            ] : null,
        ]]);
    }

    /** Those of earlier times. */
    public function history(Journal $journal): JsonResponse
    {
        $this->ensureEnabled($journal);

        return response()->json(['data' => ['roles' => $this->roles($this->masthead->history($journal))]]);
    }

    private function ensureEnabled(Journal $journal): void
    {
        abort_unless($journal->enable_enrollment_masthead, 404);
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
