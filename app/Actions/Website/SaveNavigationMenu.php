<?php

namespace App\Actions\Website;

use App\Models\NavigationMenu;
use Illuminate\Support\Facades\DB;

final readonly class SaveNavigationMenu
{
    /**
     * @param  array<string, mixed>  $changes
     * @param  list<array{itemId: int, children?: list<array{itemId: int}>}>|null  $items  all of them, null to leave them
     */
    public function handle(NavigationMenu $menu, array $changes, ?array $items): void
    {
        DB::transaction(function () use ($menu, $changes, $items) {
            $menu->fill($changes)->save();

            if ($items !== null) {
                $menu->assignments()->delete();
                $this->add($menu, $items);
            }
        });
    }

    /** @param list<array{itemId: int, children?: list<array{itemId: int}>}> $items */
    private function add(NavigationMenu $menu, array $items, ?int $parentId = null): void
    {
        foreach ($items as $position => $item) {
            $menu->assignments()->create(['navigation_menu_item_id' => $item['itemId'], 'parent_id' => $parentId, 'seq' => $position]);
            $this->add($menu, $item['children'] ?? [], $item['itemId']);
        }
    }
}
