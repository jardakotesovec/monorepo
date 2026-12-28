<?php

namespace App\Listeners;

use App\Actions\Publications\LookUpReferences;
use App\Enums\CitationProcessingStatus;
use App\Events\PublicationVersionCreated;
use App\Models\Citation;

/** A version can be copied while its references are still looked up. */
final readonly class ContinueLookUp
{
    public function __construct(private LookUpReferences $lookUp) {}

    public function handle(PublicationVersionCreated $event): void
    {
        $this->lookUp->start($event->publication->citations()->get()->filter(fn (Citation $citation) => in_array($citation->processing_status, [
            CitationProcessingStatus::Queued, CitationProcessingStatus::Crossref, CitationProcessingStatus::OpenAlex, CitationProcessingStatus::Orcid,
        ], true)));
    }
}
