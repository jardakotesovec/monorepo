<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;

/** @extends Factory<Context> */
final class ContextFactory extends Factory
{
    protected $model = Context::class;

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
