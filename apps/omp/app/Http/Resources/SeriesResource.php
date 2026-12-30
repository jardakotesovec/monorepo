<?php

namespace App\Http\Resources;

use App\Catalog\Covers;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\AssignableEditorResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section as Series;

/** @mixin Series */
final class SeriesResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fullTitle' => (string) $this->resource->name(),
            ...$this->fields(),
            'isInactive' => $this->is_inactive,
            'isEditorRestricted' => $this->editor_restricted,
            'isFeatured' => $this->featured,
            'path' => $this->resource->getAttribute('path'),
            'image' => app(Covers::class)->full($this->context, $this->resource),
            'categoryIds' => $this->categories->map(fn (Category $category) => $category->id)->values(),
            'reviewFormId' => $this->review_form_id,
            // Null for those who do not need to know.
            'editors' => $this->resource->relationLoaded('automaticEditors') ? AssignableEditorResource::collection($this->automaticEditors) : null,
            ...$this->can(),
        ];
    }
}
