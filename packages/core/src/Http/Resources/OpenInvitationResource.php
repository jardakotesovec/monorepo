<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Invitations\OfferedRole;
use Pkp\Core\Invitations\OpenInvitation;

/**
 * An invitation, for the person who got it.
 *
 * @mixin OpenInvitation
 */
final class OpenInvitationResource extends Resource
{
    public function toArray(Request $request): array
    {
        /** @var OpenInvitation $open */
        $open = $this->resource;

        return [
            'id' => $open->invitation->id,
            'type' => $this->enum($open->invitation->type),
            'email' => $open->invitation->address(),
            'expiresAt' => $open->invitation->expiry_date->toIso8601String(),
            // "signIn" or "signOut" have to be done first.
            'obstacle' => $open->obstacle()?->value,
            'needsAccount' => $open->needsAccount(),
            'suggestedAccount' => $open->needsAccount() ? $open->suggestedAccount() : null,
            'roles' => $open->roles()->map(fn (OfferedRole $role) => [
                'name' => $role->userGroup->name,
                'startDate' => $role->from?->toDateString(),
                'endDate' => $role->until?->toDateString(),
            ])->values(),
        ];
    }
}
