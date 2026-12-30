<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Highlight;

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
