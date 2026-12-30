<?php

namespace App\Http\Resources;

use App\Models\Chapter;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Contributor;

/** @mixin Chapter */
final class ChapterResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'publicationId' => $this->publication_id,
            'sourceChapterId' => $this->source_chapter_id,
            'fullTitle' => $this->resource->fullTitle(),
            ...$this->fields(),
            'doi' => $this->doi?->doi,
            'authors' => $this->authors->map(fn (Contributor $author) => ['id' => $author->id, 'name' => $author->name()])->values(),
            ...$this->can(),
        ];
    }
}
