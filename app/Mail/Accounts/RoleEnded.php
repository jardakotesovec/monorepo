<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Models\UserGroup;
use Illuminate\Support\Collection;

#[MailType(
    key: 'USER_ROLE_END',
    name: 'mailable.userRoleEndNotify.name',
    description: 'mailable.userRoleEndNotify.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class RoleEnded extends TemplateMail
{
    /** @param Collection<int, UserGroup> $userGroups of one journal */
    public function __construct(private readonly Collection $userGroups)
    {
        parent::__construct($userGroups->first()?->loadMissing('journal')->journal);
    }

    #[Variable('emailTemplate.variable.userRoleEnd.roleRemoved')]
    public function roleRemoved(): string
    {
        return $this->enumerate($this->userGroups->map(fn (UserGroup $group) => (string) $group->name));
    }
}
