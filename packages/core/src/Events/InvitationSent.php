<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Invitations\InvitationLink;
use Pkp\Core\Models\Invitation;

/**
 * Send the invitation by email to its address(). The links have a secret key, so a
 * queued listener has to implement ShouldBeEncrypted, and they must not be
 * logged.
 *
 * What it says depends on the type. For a change of the email address there is
 * a notice to the present address as well, with the link to decline only.
 */
final readonly class InvitationSent
{
    use Dispatchable, SerializesModels;

    /** @param array{subject: string, body: string}|null $message written by the inviter in place of the template */
    public function __construct(
        public Invitation $invitation,
        public InvitationLink $link,
        public ?array $message = null,
    ) {}
}
