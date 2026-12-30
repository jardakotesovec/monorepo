<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\RorOrganization;

/** @extends Factory<RorOrganization> */
final class RorOrganizationFactory extends Factory
{
    protected $model = RorOrganization::class;

    public function definition(): array
    {
        return [
            'ror' => fake()->unique()->regexify('https://ror\.org/0[a-hj-km-np-tv-z0-9]{6}[0-9]{2}'),
            'display_locale' => 'en',
            'name' => ['en' => fake()->company()],
            'search_phrase' => fn (array $attributes) => implode(' ', [$attributes['ror'], ...array_values($attributes['name'])]),
        ];
    }
}
