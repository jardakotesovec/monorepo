<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;

/** Something that can be exported: `id`, `title` and a `note` to tell it from others. */
final class ToolChoiceResource extends Resource
{
    public function toArray(Request $request): array
    {
        return $this->resource;
    }
}
