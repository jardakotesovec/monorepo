<?php

namespace App\Listeners;

use Pkp\Core\Events\CheckingSubmission;
use Pkp\Galleys\Galley;

/** Readers need something to read before a preprint can be submitted. A link to another place is enough. */
final class RequireGalley
{
    public function handle(CheckingSubmission $event): void
    {
        $galleys = $event->submission->currentPublication()->firstOrFail()->galleys()->with('submissionFile.genre')->get();

        if (! $galleys->contains(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary())) {
            $event->problems->add('galleys', __('author.submit.noFiles'));
        }
    }
}
