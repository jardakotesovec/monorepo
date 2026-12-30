<?php

namespace App\Http\Resources;

use App\Models\Issue;
use Illuminate\Http\Request;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Http\Resources\DoiEntryResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Support\CurrentContext;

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
            'url' => $this->resource->setRelation('context', app(CurrentContext::class)->get())->url(),
            'isPublished' => $this->published,
            'publicationDate' => $this->date_published?->toDateString(),
            'dois' => DoiEntryResource::collection($this->inventory->of($this->resource)),
        ];
    }
}
