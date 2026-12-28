<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\NavigationMenu;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NavigationMenu> */
final class NavigationMenuFactory extends Factory
{
    protected $model = NavigationMenu::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'title' => fake()->unique()->words(3, true),
            'area_name' => '',
        ];
    }
}
