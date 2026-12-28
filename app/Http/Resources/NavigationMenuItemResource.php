<?php

namespace App\Http\Resources;

use App\Models\NavigationMenuItem;
use Illuminate\Http\Request;

/** @mixin NavigationMenuItem */
final class NavigationMenuItemResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        $type = $this->resource->builtInType();

        return [
            'id' => $this->id,
            'type' => $type === null ? $this->type : $this->enum($type),
            // With the standard title of the type if there is no other.
            'name' => $this->resource->displayTitle($request->user()),
            'path' => $this->path,
            ...$this->fields(),
            'condition' => $type?->condition() === null ? null : __($type->condition()),
            ...$this->can(),
        ];
    }
}
