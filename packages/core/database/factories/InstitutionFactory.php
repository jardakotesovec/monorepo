<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Institution;

/** @extends Factory<Institution> */
final class InstitutionFactory extends Factory
{
    protected $model = Institution::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'name' => ['en' => fake()->company()],
        ];
    }
}
