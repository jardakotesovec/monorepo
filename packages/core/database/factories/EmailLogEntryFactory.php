<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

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
