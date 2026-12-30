<?php

namespace App\Listeners;

use Pkp\Core\Events\NotingContextIdentity;

/** A published book keeps the name, the place and the code that its publisher had on this day. */
final class NotePublisher
{
    public function handle(NotingContextIdentity $event): void
    {
        $event->published->fill([
            'publisher' => $event->context->getAttribute('publisher'),
            // A plugin can know a place for a press that has not said where it is.
            'publisher_location' => $event->context->getAttribute('location') ?: $event->published->getAttribute('publisher_location'),
            'code_type' => $event->context->getAttribute('code_type'),
            'code_value' => $event->context->getAttribute('code_value'),
        ]);
    }
}
