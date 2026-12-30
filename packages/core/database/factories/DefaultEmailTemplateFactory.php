<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\DefaultEmailTemplate;

/** @extends Factory<DefaultEmailTemplate> */
final class DefaultEmailTemplateFactory extends Factory
{
    protected $model = DefaultEmailTemplate::class;

    public function definition(): array
    {
        return [
            'email_key' => fake()->unique()->lexify('EMAIL_????????'),
            'locale' => 'en',
            'name' => fake()->words(3, true),
            'subject' => fake()->sentence(),
            'body' => '<p>'.fake()->paragraph().'</p>',
        ];
    }
}
