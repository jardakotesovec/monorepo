<?php

namespace App\Listeners;

use App\Oai\ArticlesForHarvesters;
use App\Oai\DriverSet;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Models\Publication;
use Pkp\Core\Oai\Tombstones;

/** Tells harvesters which record is gone after an article, or one of its versions, went offline. */
final readonly class BuryArticles
{
    public function __construct(private Tombstones $tombstones) {}

    public function handle(PublicationUnpublished $event): void
    {
        $article = $event->publication->loadMissing('section');

        // What was only scheduled was never harvested, and neither was anything without a section.
        if ($event->previousStatus !== PublicationStatus::Published || $article->section === null) {
            return;
        }

        $sets = DriverSet::has($article) ? [DriverSet::SET] : [];
        $version = $article;

        if ($event->wasCurrent) {
            $this->tombstones->bury(ArticlesForHarvesters::current($article->submission_id), $article, $sets);
            // An earlier version may have taken its place, and is no earlier version any more.
            $version = $article->submission()->firstOrFail()->currentPublication;
        }

        if ($version !== null && $this->hasRecordOfItsOwn($version)) {
            $this->tombstones->bury(ArticlesForHarvesters::version($version), $article, $sets);
        }
    }

    /** Only where versions have DOIs of their own. */
    private function hasRecordOfItsOwn(Publication $version): bool
    {
        $journal = $version->submission->context;

        return $journal->enable_dois && $journal->doi_versioning && $version->version_stage !== null && $version->version_major !== null;
    }
}
