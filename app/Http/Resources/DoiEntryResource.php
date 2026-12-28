<?php

namespace App\Http\Resources;

use App\Dois\DoiEntry;
use App\Dois\RegistrationAgencies;
use App\Enums\DoiStatus;
use App\Support\CurrentJournal;
use Illuminate\Http\Request;

/** @mixin DoiEntry */
final class DoiEntryResource extends Resource
{
    public function toArray(Request $request): array
    {
        $isKnownToAgency = in_array($this->doi?->status, [DoiStatus::Submitted, DoiStatus::Registered], true);
        $journal = app(CurrentJournal::class)->get();
        $agency = $this->doi === null || $journal === null ? null : app(RegistrationAgencies::class)->registrarOf($this->doi, $journal);

        return [
            'type' => $this->type->value,
            'id' => $this->itemId,
            'label' => $this->label,
            'isPublished' => $this->isPublished,
            'doi' => $this->doi?->doi,
            'url' => $this->doi?->url(),
            'status' => $this->enum($this->doi?->status),
            'registrationAgency' => $this->doi?->registration_agency,
            'registrationAgencyTitle' => $agency?->title() ?? $this->doi?->registration_agency,
            'registrationMessage' => $this->doi?->registration_message,
            // Where everybody can see it, once it is registered.
            'recordUrl' => in_array($this->doi?->status, [DoiStatus::Registered, DoiStatus::Stale], true) ? $agency?->recordUrl($this->doi, $journal) : null,
            'can' => ['update' => ! $isKnownToAgency],
        ];
    }
}
