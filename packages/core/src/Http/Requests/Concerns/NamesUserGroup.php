<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\CurrentContext;

/** For requests about participants: `userGroupId` is the role in which they work on the submission. */
trait NamesUserGroup
{
    private function isAssignable(): Exists
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');

        return Rule::exists(UserGroup::class, 'user_group_id')
            ->where('context_id', app(CurrentContext::class)->id())
            ->whereIn('role_id', self::assignableRoles($this->user(), $submission));
    }

    public function userGroup(): UserGroup
    {
        return UserGroup::query()->with('stages')->findOrFail($this->integer('userGroupId'));
    }

    /**
     * Reviewers are asked for a review instead.
     *
     * @return list<int>
     */
    public static function assignableRoles(User $user, Submission $submission): array
    {
        return array_column([
            Role::Manager, Role::SectionEditor, Role::Assistant,
            // Who is missing among the candidates is an author already.
            ...($user->can('viewAuthors', $submission) ? [Role::Author] : []),
        ], 'value');
    }
}
