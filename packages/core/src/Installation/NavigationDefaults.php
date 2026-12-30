<?php

namespace Pkp\Core\Installation;

use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;

/** The menus that the site and every new context start with. */
final class NavigationDefaults
{
    private const string OF_THE_SITE = 'user';

    public function create(?Context $context): void
    {
        ['menus' => $menus, 'unused' => $unused] = DefaultText::data('navigation_menus');

        if ($context === null) {
            $menus = [self::OF_THE_SITE => $menus[self::OF_THE_SITE]];
            $unused = [];
        }

        foreach ($menus as $area => ['title' => $title, 'items' => $items]) {
            $menu = NavigationMenu::create(['context_id' => $context?->id, 'area_name' => $area, 'title' => $title]);
            $this->addItems($menu, $items);
        }

        foreach ($unused as [$type, $title]) {
            $this->item($context->id, $type, $title);
        }
    }

    /** @param list<array{0: NavigationMenuItemType|string, 1: string, 2?: list<array{NavigationMenuItemType|string, string}>}> $items */
    private function addItems(NavigationMenu $menu, array $items, ?NavigationMenuItem $parent = null): void
    {
        foreach ($items as $position => $entry) {
            $item = $this->item($menu->context_id, $entry[0], $entry[1]);
            $menu->assignments()->create(['navigation_menu_item_id' => $item->id, 'parent_id' => $parent?->id, 'seq' => $position]);
            $this->addItems($menu, $entry[2] ?? [], $item);
        }
    }

    /** @param NavigationMenuItemType|string $type  or the name of a MenuItemType of the application */
    private function item(?int $contextId, NavigationMenuItemType|string $type, string $title): NavigationMenuItem
    {
        return NavigationMenuItem::create(['context_id' => $contextId, 'type' => $type instanceof NavigationMenuItemType ? $type->value : $type, 'title_locale_key' => $title]);
    }
}
