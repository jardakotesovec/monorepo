<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Website\MenuItemTypes;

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
            'condition' => $type === null ? app(MenuItemTypes::class)->named((string) $this->type)?->condition() : $this->translated($type->condition()),
            ...$this->can(),
        ];
    }

    private function translated(?string $key): ?string
    {
        return $key === null ? null : __($key);
    }
}
