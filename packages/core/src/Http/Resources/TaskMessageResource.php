<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Note;

/** @mixin Note */
final class TaskMessageResource extends Resource
{
    public function __construct(Note $resource, private readonly EditorialTask $task)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'isFirst' => $this->is_headnote,
            'text' => $this->contents,
            // Null: the system.
            'author' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name(), 'username' => $this->user->username] : null,
            'createdAt' => $this->date_created->toIso8601String(),
            'files' => SubmissionFileResource::collection($this->files),
            'can' => ['delete' => Gate::allows('deleteMessage', [$this->task, $this->resource])],
        ];
    }
}
