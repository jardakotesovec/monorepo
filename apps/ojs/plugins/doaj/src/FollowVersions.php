<?php

namespace Doaj;

use Doaj\Jobs\WithdrawArticle;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\PublicationVersionCreated;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;

/** Notes when DOAJ does not have the present state of an article any more. The next daily run sends it. */
final readonly class FollowVersions
{
    /** The record belongs to the version it was made from. */
    public function created(PublicationVersionCreated $event): void
    {
        Article::reset($event->publication);
    }

    public function changed(PublicationPublished|PublicationChanged $event): void
    {
        $version = $event->publication;

        if (! $version->isPublished()) {
            return;
        }

        $journal = $version->submission->context;
        $shown = new Articles($journal)->standingFor($version);

        // DOAJ is not told about older versions.
        if ($shown?->id === $version->id) {
            $this->markOutdated($shown, $journal);
        }
    }

    public function unpublished(PublicationUnpublished $event): void
    {
        $version = $event->publication;
        $journal = $version->submission->context;
        $shown = new Articles($journal)->standingFor($version);

        if ($shown === null) {
            $this->markOutdated($version, $journal);
            WithdrawArticle::dispatchIf(DoajClient::canAsk($journal) && Article::of($version, $journal)->recordId() !== null, $journal, $version)->afterCommit();
        } elseif ($version->versionRank() > $shown->versionRank()) {
            $this->markOutdated($shown, $journal);
        }
    }

    private function markOutdated(Publication $version, Journal $journal): void
    {
        $article = Article::of($version, $journal);

        // What waits in the queue is sent as it is then.
        if ($article->status() === Status::Failed || ($article->status() !== Status::Submitted && $article->isKnownToDoaj())) {
            $article->needsSync();
        }
    }
}
