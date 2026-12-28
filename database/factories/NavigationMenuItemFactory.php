<?php

namespace Database\Factories;

use App\Enums\NavigationMenuItemType;
use App\Models\Journal;
use App\Models\NavigationMenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NavigationMenuItem> */
final class NavigationMenuItemFactory extends Factory
{
    protected $model = NavigationMenuItem::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'type' => NavigationMenuItemType::Custom->value,
            'path' => fake()->unique()->slug(2),
            'title' => ['en' => fake()->words(2, true)],
            'content' => ['en' => '<p>'.fake()->paragraph().'</p>'],
        ];
    }
}
