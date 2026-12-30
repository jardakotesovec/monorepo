<?php

namespace Pkp\Core\Actions\Accounts;

use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Models\User;

/** Go back to the own account after working as another user. */
final readonly class StopImpersonation
{
    public function __construct(private Impersonation $impersonation, private Audit $audit) {}

    /** @return User|null the own account. Null if nobody worked as this user */
    public function handle(User $user): ?User
    {
        if ($this->impersonation->impersonatorId() === null) {
            return null;
        }

        $this->audit->record(AuditEvent::ImpersonationEnded, ['targetUserId' => $user->id]);

        return $this->impersonation->stop();
    }
}
