<?php

namespace App\Http\Resources;

use App\Dois\DoiInventory;
use App\Models\Issue;
use App\Support\CurrentJournal;
use Illuminate\Http\Request;

/** @mixin Issue */
final class IssueDoisResource extends Resource
{
    public function __construct(Issue $issue, private readonly DoiInventory $inventory)
    {
        parent::__construct($issue);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'identification' => $this->identification(),
            'url' => $this->resource->setRelation('journal', app(CurrentJournal::class)->get())->url(),
            'isPublished' => $this->published,
            'publicationDate' => $this->date_published?->toDateString(),
            'dois' => DoiEntryResource::collection($this->inventory->ofIssue($this->resource)),
        ];
    }
}
