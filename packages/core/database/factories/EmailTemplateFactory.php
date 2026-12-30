<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EmailTemplate;

/** @extends Factory<EmailTemplate> */
final class EmailTemplateFactory extends Factory
{
    protected $model = EmailTemplate::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'email_key' => fake()->unique()->lexify('EMAIL_????????'),
            'name' => ['en' => fake()->words(3, true)],
            'subject' => ['en' => fake()->sentence()],
            'body' => ['en' => '<p>'.fake()->paragraph().'</p>'],
        ];
    }
}
