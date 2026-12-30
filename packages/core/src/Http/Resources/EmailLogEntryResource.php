<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Support\Html;

/** @mixin EmailLogEntry */
final class EmailLogEntryResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->enum($this->event_type),
            'sentAt' => $this->date_sent->toIso8601String(),
            // The mail server did not take it, although it was tried several times.
            'failedAt' => $this->date_failed?->toIso8601String(),
            'actor' => $this->sender?->name(),
            'from' => $this->from_address,
            'to' => $this->recipients,
            'cc' => $this->cc_recipients,
            'bcc' => $this->bcc_recipients,
            'subject' => $this->subject,
            'body' => Html::clean($this->withoutKeys((string) $this->body)),
        ];
    }

    /** Links can sign in the recipient, e.g. a reviewer. Whoever reads the log must not be able to use them. */
    private function withoutKeys(string $body): string
    {
        return preg_replace('/([?&;](?:\w*key|\w*token|signature|validate)(?:=|&#61;))[^"\'&<>\s]+/i', '$1…', $body);
    }
}
