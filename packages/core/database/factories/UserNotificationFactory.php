<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\NotificationLevel;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;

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
