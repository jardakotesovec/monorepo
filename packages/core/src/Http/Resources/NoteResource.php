<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\Note;

/**
 * What the editorial team noted about a submission or a file.
 *
 * @mixin Note
 */
final class NoteResource extends Resource
{
    protected array $abilities = ['delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->contents,
            // Null: the account is gone.
            'author' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name()] : null,
            'createdAt' => $this->date_created->toIso8601String(),
            ...$this->can(),
        ];
    }
}
