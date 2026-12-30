<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenuItem;

/** @extends Factory<NavigationMenuItem> */
final class NavigationMenuItemFactory extends Factory
{
    protected $model = NavigationMenuItem::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'type' => NavigationMenuItemType::Custom->value,
            'path' => fake()->unique()->slug(2),
            'title' => ['en' => fake()->words(2, true)],
            'content' => ['en' => '<p>'.fake()->paragraph().'</p>'],
        ];
    }
}
