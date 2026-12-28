<?php

namespace App\Http\Resources;

use App\Invitations\OfferedRole;
use App\Models\Invitation;
use App\Models\UserGroupMembership;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * An invitation to take roles in the journal, for those who sent it.
 *
 * @mixin Invitation
 */
final class InvitationResource extends Resource
{
    protected array $abilities = ['cancel'];

    /** @param Collection<int, OfferedRole> $roles */
    public function __construct(Invitation $invitation, private readonly Collection $roles)
    {
        parent::__construct($invitation);
    }

    public function toArray(Request $request): array
    {
        // Whether a stranger has an account in another journal is not told.
        $isKnown = $this->user?->memberships
            ->contains(fn (UserGroupMembership $role) => $role->userGroup->context_id === $this->context_id) ?? false;

        return [
            'id' => $this->id,
            'status' => $this->enum($this->status),
            'email' => $this->resource->address(),
            'userId' => $isKnown ? $this->user_id : null,
            'name' => $isKnown ? $this->user->name() : $this->resource->suggestedName(),
            /** @var array<string, string>|null What was suggested for a new account. */
            'givenName' => $this->payload['givenName'] ?? null,
            /** @var array<string, string>|null */
            'familyName' => $this->payload['familyName'] ?? null,
            /** @var array<string, string>|null */
            'affiliation' => $this->payload['affiliation'] ?? null,
            /** @var string|null */
            'country' => $this->payload['userCountry'] ?? null,
            'inviter' => $this->inviter?->name(),
            'sentAt' => $this->created_at?->toIso8601String(),
            'expiresAt' => $this->expiry_date?->toIso8601String(),
            'roles' => $this->roles->map(fn (OfferedRole $role) => [
                'userGroupId' => $role->userGroup->id,
                'name' => $role->userGroup->name,
                'startDate' => $role->from?->toDateString(),
                'endDate' => $role->until?->toDateString(),
                'isOnMasthead' => $role->masthead,
            ])->values(),
            ...$this->can(),
        ];
    }
}
