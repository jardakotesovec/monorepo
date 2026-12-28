<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Models\UserGroupMembership;

#[MailType(
    key: 'USER_ROLE_MASTHEAD_UPDATE',
    name: 'mailable.userRoleMastheadUpdateNotify.name',
    description: 'mailable.userRoleMastheadUpdateNotify.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::SubscriptionManager],
)]
final class MastheadVisibilityChanged extends TemplateMail
{
    public function __construct(private readonly UserGroupMembership $membership)
    {
        parent::__construct($membership->loadMissing('userGroup.journal')->userGroup->journal);
    }

    #[Variable('emailTemplate.variable.userRoleMastheadUpdateNotify.roleNameAndDates')]
    public function roleNameAndDates(): string
    {
        $values = [
            'roleName' => (string) $this->membership->userGroup->name,
            'startDate' => $this->longDate($this->membership->date_start),
            'endDate' => $this->longDate($this->membership->date_end),
        ];

        return match (true) {
            $values['startDate'] && $values['endDate'] => __('emailTemplate.variable.userRoleMastheadUpdateNotify.roleNameAndDates.value', $values),
            $values['startDate'] !== null => __('emailTemplate.variable.userRoleMastheadUpdateNotify.roleNameAndDates.startDate', $values),
            $values['endDate'] !== null => __('emailTemplate.variable.userRoleMastheadUpdateNotify.roleNameAndDates.endDate', $values),
            default => $values['roleName'],
        };
    }

    #[Variable('emailTemplate.variable.userRoleMastheadUpdateNotify.appearOnMasthead')]
    public function appearOnMasthead(): string
    {
        return $this->membership->masthead ? __('invitation.masthead.show') : __('invitation.masthead.hidden');
    }
}
