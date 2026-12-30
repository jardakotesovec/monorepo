<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** @extends Factory<EventLogEntry> */
final class EventLogEntryFactory extends Factory
{
    protected $model = EventLogEntry::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Submission)->getMorphClass(),
            'assoc_id' => Submission::factory(),
            'user_id' => User::factory(),
            'event_type' => SubmissionLogEvent::Submitted,
            'message' => 'submission.event.submissionSubmitted',
        ];
    }
}
