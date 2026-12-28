<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Section> */
final class SectionFactory extends Factory
{
    protected $model = Section::class;

    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'title' => ['en' => fake()->words(2, true)],
            'abbreviation' => ['en' => fake()->lexify('???')],
        ];
    }
}
