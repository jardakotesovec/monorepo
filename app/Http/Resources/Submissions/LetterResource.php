<?php

namespace App\Http\Resources\Submissions;

use App\Http\Resources\Resource;
use App\Models\EmailLogEntry;
use App\Support\Html;
use Illuminate\Http\Request;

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
