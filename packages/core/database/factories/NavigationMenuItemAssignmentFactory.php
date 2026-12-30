<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\NavigationMenuItemAssignment;

/** @extends Factory<NavigationMenuItemAssignment> */
final class NavigationMenuItemAssignmentFactory extends Factory
{
    protected $model = NavigationMenuItemAssignment::class;

    public function definition(): array
    {
        return [
            'navigation_menu_id' => NavigationMenu::factory(),
            'navigation_menu_item_id' => fn (array $attributes) => NavigationMenuItem::factory()->create([
                'context_id' => NavigationMenu::findOrFail($attributes['navigation_menu_id'])->context_id,
            ])->id,
            'seq' => 0,
        ];
    }
}
