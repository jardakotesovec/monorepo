<?php

namespace Pkp\Core\Mail\Accounts;

use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Pkp\Core\Enums\Role;
use Pkp\Core\Invitations\InvitationLink;
use Pkp\Core\Invitations\OfferedRole;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\UserGroupMembership;

#[MailType(
    key: 'USER_ROLE_ASSIGNMENT_INVITATION',
    name: 'mailable.userRoleAssignmentInvitationNotify.name',
    description: 'mailable.userRoleAssignmentInvitationNotify.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class InvitationToRoles extends TemplateMail
{
    public function __construct(private readonly Invitation $invitation, private readonly InvitationLink $link)
    {
        parent::__construct($invitation->loadMissing('context')->context);
    }

    #[Variable('emailTemplate.variable.invitation.inviterName')]
    public function inviterName(): string
    {
        return (string) $this->invitation->loadMissing('inviter')->inviter?->name();
    }

    #[Variable('emailTemplate.variable.invitation.rolesAdded')]
    public function rolesAdded(): HtmlString
    {
        return $this->sections('emails.userRoleAssignmentInvitationNotify.newlyAssignedRoles', OfferedRole::of($this->invitation));
    }

    #[Variable('emailTemplate.variable.invitation.existingRoles')]
    public function existingRoles(): HtmlString
    {
        $user = $this->invitation->loadMissing('user')->user;
        $roles = $user?->memberships()->active()->with('userGroup')
            ->whereRelation('userGroup', 'context_id', $this->invitation->context_id)
            ->get()
            ->map(fn (UserGroupMembership $membership) => new OfferedRole($membership->userGroup, $membership->date_start, $membership->date_end, $membership->masthead));

        return $this->sections('emails.userRoleAssignmentInvitationNotify.alreadyAssignedRoles', $roles ?? collect());
    }

    #[Variable('emailTemplate.variable.invitation.acceptUrl', secret: true)]
    public function acceptUrl(): string
    {
        return $this->link->accept();
    }

    #[Variable('emailTemplate.variable.invitation.declineUrl', secret: true)]
    public function declineUrl(): string
    {
        return $this->link->decline();
    }

    /** @param Collection<int, OfferedRole> $roles */
    private function sections(string $title, Collection $roles): HtmlString
    {
        return new HtmlString($roles->isEmpty() ? '' : __($title).$roles->values()->map($this->section(...))->implode(''));
    }

    private function section(OfferedRole $role, int $index): string
    {
        $name = e((string) $role->userGroup->name);

        return __('emails.userRoleAssignmentInvitationNotify.userGroupSection', [
            'sectionNumber' => $index + 1,
            'sectionName' => $name,
            'dateStart' => e($this->shortDate($role->from)),
            'sectionEndingDate' => $role->until ? __('emails.userRoleAssignmentInvitationNotify.userGroupSectionEndingDate', ['dateEnd' => e($this->shortDate($role->until))]) : '',
            'sectionMastheadAppear' => $this->hasMasthead($role) ? __(
                $role->masthead ? 'emails.userRoleAssignmentInvitationNotify.userGroupSectionWillAppear' : 'emails.userRoleAssignmentInvitationNotify.userGroupSectionWillNotAppear',
                ['contextName' => e((string) $this->context()?->name), 'sectionName' => $name],
            ) : '',
        ]);
    }

    /** Whether the context lists people with this role at all. */
    private function hasMasthead(OfferedRole $role): bool
    {
        $context = $this->context();

        return $context?->enable_enrollment_masthead
            && ($role->userGroup->role_id === Role::Reviewer ? $context->enable_enrollment_masthead_reviewers : $role->userGroup->masthead);
    }
}
