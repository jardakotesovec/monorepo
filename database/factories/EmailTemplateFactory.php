<?php

namespace Database\Factories;

use App\Models\EmailTemplate;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmailTemplate> */
final class EmailTemplateFactory extends Factory
{
    protected $model = EmailTemplate::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'email_key' => fake()->unique()->lexify('EMAIL_????????'),
            'name' => ['en' => fake()->words(3, true)],
            'subject' => ['en' => fake()->sentence()],
            'body' => ['en' => '<p>'.fake()->paragraph().'</p>'],
        ];
    }
}
