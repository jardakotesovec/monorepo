<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Announcement;

/** @mixin Announcement */
final class AnnouncementResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'typeId' => $this->type_id,
            ...$this->fields(),
            'image' => app(PublicFiles::class)->in(Announcement::IMAGE_FOLDER)->describe($this->resource->owner(), $this->image),
            'postedAt' => $this->date_posted->toIso8601String(),
            'expiryDate' => $this->date_expire?->toDateString(),
            'isActive' => $this->resource->isActive(),
            ...$this->can(),
        ];
    }
}
