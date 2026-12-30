<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\User;

/** @extends Factory<Invitation> */
final class InvitationFactory extends Factory
{
    protected $model = Invitation::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'type' => InvitationType::UserRoles,
            'status' => InvitationStatus::Pending,
            'inviter_id' => User::factory(),
            'email' => fake()->unique()->safeEmail(),
            'key_hash' => Hash::make('invitation-key'),
            'expiry_date' => now()->addDays(3),
            'payload' => [],
        ];
    }
}
