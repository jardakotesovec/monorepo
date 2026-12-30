<?php

namespace App\Listeners;

use Pkp\Core\Events\SubmissionStarted;

/** A preprint begins with the licence of the server. It keeps the one that its author saw, also if the server changes its own. */
final class SuggestLicense
{
    public function handle(SubmissionStarted $event): void
    {
        $event->submission->currentPublication()->firstOrFail()->update(['license_url' => $event->submission->context->license_url]);
    }
}
