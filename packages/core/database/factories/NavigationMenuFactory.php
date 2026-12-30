<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenu;

/** @extends Factory<NavigationMenu> */
final class NavigationMenuFactory extends Factory
{
    protected $model = NavigationMenu::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'title' => fake()->unique()->words(3, true),
            'area_name' => '',
        ];
    }
}
