<?php

namespace Database\Factories;

use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Journal> */
final class JournalFactory extends Factory
{
    protected $model = Journal::class;

    public function definition(): array
    {
        return [
            'path' => fake()->unique()->lexify('journal?????'),
            'primary_locale' => 'en',
            'enabled' => true,
            'name' => ['en' => fake()->company()],
            'supported_locales' => ['en', 'fr_CA'],
            'supported_form_locales' => ['en', 'fr_CA'],
            'supported_submission_locales' => ['en', 'fr_CA'],
            'supported_submission_metadata_locales' => ['en', 'fr_CA'],
        ];
    }
}
