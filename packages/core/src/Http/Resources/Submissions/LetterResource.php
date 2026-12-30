<?php

namespace Pkp\Core\Http\Resources\Submissions;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Support\Html;

/**
 * An email for the one who received it: only for them its links can stay as they are.
 *
 * @mixin EmailLogEntry
 */
final class LetterResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sentAt' => $this->date_sent->toIso8601String(),
            'subject' => $this->subject,
            'body' => Html::clean((string) $this->body),
        ];
    }
}
