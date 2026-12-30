<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;

/** @extends Factory<Section> */
final class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        return [
            ApplicationDefinition::current()->section()->contextKey => Context::factory(),
            'title' => ['en' => fake()->words(2, true)],
            // Not every application has it.
            ...Section::field('abbreviation') ? ['abbreviation' => ['en' => fake()->lexify('???')]] : [],
        ];
    }
}
