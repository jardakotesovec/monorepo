<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Support\CurrentContext;

/** @mixin DoiEntry */
final class DoiEntryResource extends Resource
{
    public function toArray(Request $request): array
    {
        $doi = $this->resource->doi();
        $isKnownToAgency = in_array($doi?->status, [DoiStatus::Submitted, DoiStatus::Registered], true);
        $context = app(CurrentContext::class)->get();
        $agency = $doi === null || $context === null ? null : app(RegistrationAgencies::class)->registrarOf($doi, $context);

        return [
            'type' => $this->type,
            'id' => (int) $this->item->getKey(),
            'label' => $this->label,
            'isPublished' => $this->isPublished,
            'doi' => $doi?->doi,
            'url' => $doi?->url(),
            'status' => $this->enum($doi?->status),
            'registrationAgency' => $doi?->registration_agency,
            'registrationAgencyTitle' => $agency?->title() ?? $doi?->registration_agency,
            'registrationMessage' => $doi?->registration_message,
            // Where everybody can see it, once it is registered.
            'recordUrl' => in_array($doi?->status, [DoiStatus::Registered, DoiStatus::Stale], true) ? $agency?->recordUrl($doi, $context) : null,
            'can' => ['update' => ! $isKnownToAgency],
        ];
    }
}
