<?php

namespace Pkp\Core\Http\Resources;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Http\Resources\Concerns\DescribesPerson;
use Pkp\Core\Models\User;
use Pkp\Core\Orcid\OrcidSettings;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;

/**
 * The own account, as its owner sees it.
 *
 * @mixin User
 */
final class ProfileResource extends Resource
{
    use DescribesPerson;

    public function toArray(Request $request): array
    {
        return [
            ...$this->person(),
            /** @var string|null An address that waits for a click on the link that was sent to it. */
            'pendingEmail' => $this->invitations->firstWhere('type', InvitationType::EmailChange)?->address(),
            // Where the user connects the own ORCID iD, or another one. Null if the context does not use ORCID.
            'orcidConnectUrl' => $this->orcidConnectUrl(),
            'registeredAt' => $this->date_registered->toIso8601String(),
            'firstRoleDate' => $this->firstRoleDate()?->toDateString(),
        ];
    }

    private function orcidConnectUrl(): ?string
    {
        $context = app(CurrentContext::class)->get();

        return OrcidSettings::active($context) === null ? null : Page::of($context, 'orcid.connect', ['for' => 'profile']);
    }

    /** For somebody who has no role in the context yet, but will have one: from when. */
    private function firstRoleDate(): ?CarbonInterface
    {
        $roles = $this->resource->memberships()->notEnded()
            ->whereRelation('userGroup', 'context_id', app(CurrentContext::class)->id());

        return $roles->clone()->active()->exists() ? null : $roles->orderBy('date_start')->first()?->date_start;
    }
}
