<?php

namespace App\Installation;

use App\Enums\NavigationMenuItemType;
use App\Models\Journal;
use App\Models\NavigationMenu;
use App\Models\NavigationMenuItem;

/** The menus that the site and every new journal start with. */
final class NavigationDefaults
{
    private const string OF_THE_SITE = 'user';

    public function create(?Journal $journal): void
    {
        ['menus' => $menus, 'unused' => $unused] = DefaultText::data('navigation_menus');

        if ($journal === null) {
            $menus = [self::OF_THE_SITE => $menus[self::OF_THE_SITE]];
            $unused = [];
        }

        foreach ($menus as $area => ['title' => $title, 'items' => $items]) {
            $menu = NavigationMenu::create(['context_id' => $journal?->id, 'area_name' => $area, 'title' => $title]);
            $this->addItems($menu, $items);
        }

        foreach ($unused as [$type, $title]) {
            $this->item($journal->id, $type, $title);
        }
    }

    /** @param list<array{0: NavigationMenuItemType, 1: string, 2?: list<array{NavigationMenuItemType, string}>}> $items */
    private function addItems(NavigationMenu $menu, array $items, ?NavigationMenuItem $parent = null): void
    {
        foreach ($items as $position => $entry) {
            $item = $this->item($menu->context_id, $entry[0], $entry[1]);
            $menu->assignments()->create(['navigation_menu_item_id' => $item->id, 'parent_id' => $parent?->id, 'seq' => $position]);
            $this->addItems($menu, $entry[2] ?? [], $item);
        }
    }

    private function item(?int $journalId, NavigationMenuItemType $type, string $title): NavigationMenuItem
    {
        return NavigationMenuItem::create(['context_id' => $journalId, 'type' => $type->value, 'title_locale_key' => $title]);
    }
}
