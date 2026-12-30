<?php

namespace Funding\Ojs;

use App\Events\JatsComposing;

/** <funding-statement> at the end of the <funding-group>, which has the funders if there are any. */
final class AddToJats
{
    public function handle(JatsComposing $event): void
    {
        $role = $event->article->getAttribute('funder_role')->in($event->article->submission->locale);

        if (blank($role)) {
            return;
        }

        $jats = $event->document;
        $group = $jats->getElementsByTagName('funding-group')->item(0)
            ?? $jats->getElementsByTagName('article-meta')->item(0)?->appendChild($jats->createElement('funding-group'));
        $group?->appendChild($jats->createElement('funding-statement'))->append($role);
    }
}
