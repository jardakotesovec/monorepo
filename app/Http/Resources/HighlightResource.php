<?php

namespace App\Http\Resources;

use App\Files\PublicFiles;
use App\Models\Highlight;
use Illuminate\Http\Request;

/** @mixin Highlight */
final class HighlightResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            ...$this->fields(),
            'image' => app(PublicFiles::class)->in(Highlight::IMAGE_FOLDER)->describe($this->resource->owner(), $this->image),
            ...$this->can(),
        ];
    }
}
