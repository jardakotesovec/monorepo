<?php

namespace Pkp\Core\Listeners;

use Pkp\Core\Actions\Publications\LookUpReferences;
use Pkp\Core\Enums\CitationProcessingStatus;
use Pkp\Core\Events\PublicationVersionCreated;
use Pkp\Core\Models\Citation;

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
