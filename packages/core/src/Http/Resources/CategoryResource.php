<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Category;

/** @mixin Category */
final class CategoryResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parentId' => $this->parent_id,
            'path' => $this->path,
            ...$this->fields(),
            'image' => app(PublicFiles::class)->describe($this->context, $this->image),
            // Null for those who do not need to know.
            'editors' => $this->resource->relationLoaded('automaticEditors') ? AssignableEditorResource::collection($this->automaticEditors) : null,
            ...$this->can(),
        ];
    }
}
