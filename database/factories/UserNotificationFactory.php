<?php

namespace Database\Factories;

use App\Enums\NotificationLevel;
use App\Enums\NotificationType;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserNotification> */
final class UserNotificationFactory extends Factory
{
    protected $model = UserNotification::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Submission)->getMorphClass(),
            'assoc_id' => Submission::factory(),
            'context_id' => fn (array $attributes) => Submission::find($attributes['assoc_id'])?->context_id,
            'user_id' => User::factory(),
            'level' => NotificationLevel::Task,
            'type' => NotificationType::SubmissionSubmitted,
        ];
    }
}
