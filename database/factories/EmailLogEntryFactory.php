<?php

namespace Database\Factories;

use App\Enums\EmailLogEvent;
use App\Models\EmailLogEntry;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EmailLogEntry> */
final class EmailLogEntryFactory extends Factory
{
    protected $model = EmailLogEntry::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Submission)->getMorphClass(),
            'assoc_id' => Submission::factory(),
            'sender_id' => User::factory(),
            'event_type' => EmailLogEvent::EditorToAuthor,
            'from_address' => '"Editor" <editor@example.org>',
            'recipients' => '"Author" <author@example.org>',
            'subject' => fake()->sentence(),
            'body' => '<p>'.fake()->sentence().'</p>',
        ];
    }
}
