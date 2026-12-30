<?php

namespace Pkp\Core\Invitations;

/** What a person has to do before they can accept an invitation. */
enum Obstacle: string
{
    /** The link alone does not show well enough that this is their account. */
    case SignIn = 'signIn';

    /** They are signed in as somebody else, or already have an account and the invitation is for a new one. */
    case SignOut = 'signOut';
}
