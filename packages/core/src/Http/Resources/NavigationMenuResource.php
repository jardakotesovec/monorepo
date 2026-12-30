<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItemAssignment;

/** @mixin NavigationMenu */
final class NavigationMenuResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'area' => $this->area_name ?: null,
            'items' => $this->resource->entries()->map(fn (NavigationMenuItemAssignment $entry) => [
                'itemId' => $entry->navigation_menu_item_id,
                'children' => $this->resource->entries($entry)
                    ->map(fn (NavigationMenuItemAssignment $child) => ['itemId' => $child->navigation_menu_item_id]),
            ]),
            ...$this->can(),
        ];
    }
}
