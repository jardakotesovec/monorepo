<?php

namespace Database\Factories;

use App\Models\NavigationMenu;
use App\Models\NavigationMenuItem;
use App\Models\NavigationMenuItemAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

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
