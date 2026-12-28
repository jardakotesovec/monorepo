<?php

namespace App\Enums;

/** What happens when an invitation is accepted, stored in invitations.type. */
enum InvitationType: string
{
    /** The person gets roles in the journal, and an account if they have none. */
    case UserRoles = 'userRoleAssignment';

    /** The reviewer can open the review without signing in first. */
    case ReviewerAccess = 'reviewerAccess';

    /** The new account is activated. */
    case Registration = 'registrationAccess';

    /** The new email address of the account takes effect. */
    case EmailChange = 'changeProfileEmail';
}
