<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\NotificationChannel;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\User;

/** @extends Factory<NotificationOptOut> */
final class NotificationOptOutFactory extends Factory
{
    protected $model = NotificationOptOut::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'context_id' => Context::factory(),
            'setting_name' => NotificationChannel::Email,
            'setting_value' => NotificationType::NewAnnouncement,
        ];
    }
}
