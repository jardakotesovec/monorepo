<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\Journal;
use App\Models\NotificationOptOut;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<NotificationOptOut> */
final class NotificationOptOutFactory extends Factory
{
    protected $model = NotificationOptOut::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'context_id' => Journal::factory(),
            'setting_name' => NotificationChannel::Email,
            'setting_value' => NotificationType::NewAnnouncement,
        ];
    }
}
