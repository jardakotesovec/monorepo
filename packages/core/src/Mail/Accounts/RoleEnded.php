<?php

namespace Pkp\Core\Mail\Accounts;

use Illuminate\Support\Collection;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\UserGroup;

#[MailType(
    key: 'USER_ROLE_END',
    name: 'mailable.userRoleEndNotify.name',
    description: 'mailable.userRoleEndNotify.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class RoleEnded extends TemplateMail
{
    /** @param Collection<int, UserGroup> $userGroups of one context */
    public function __construct(private readonly Collection $userGroups)
    {
        parent::__construct($userGroups->first()?->loadMissing('context')->context);
    }

    #[Variable('emailTemplate.variable.userRoleEnd.roleRemoved')]
    public function roleRemoved(): string
    {
        return $this->enumerate($this->userGroups->map(fn (UserGroup $group) => (string) $group->name));
    }
}
