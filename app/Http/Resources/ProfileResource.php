<?php

namespace App\Http\Resources;

use App\Enums\InvitationType;
use App\Http\Resources\Concerns\DescribesPerson;
use App\Models\User;
use App\Orcid\OrcidSettings;
use App\Routing\Page;
use App\Support\CurrentJournal;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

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
            // Where the user connects the own ORCID iD, or another one. Null if the journal does not use ORCID.
            'orcidConnectUrl' => $this->orcidConnectUrl(),
            'registeredAt' => $this->date_registered->toIso8601String(),
            'firstRoleDate' => $this->firstRoleDate()?->toDateString(),
        ];
    }

    private function orcidConnectUrl(): ?string
    {
        $journal = app(CurrentJournal::class)->get();

        return OrcidSettings::active($journal) === null ? null : Page::of($journal, 'orcid.connect', ['for' => 'profile']);
    }

    /** For somebody who has no role in the journal yet, but will have one: from when. */
    private function firstRoleDate(): ?CarbonInterface
    {
        $roles = $this->resource->memberships()->notEnded()
            ->whereRelation('userGroup', 'context_id', app(CurrentJournal::class)->id());

        return $roles->clone()->active()->exists() ? null : $roles->orderBy('date_start')->first()?->date_start;
    }
}
