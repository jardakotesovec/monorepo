<?php

namespace Database\Factories;

use App\Enums\SubmissionLogEvent;
use App\Models\EventLogEntry;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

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
