<?php

namespace Database\Factories;

use App\Enums\InvitationStatus;
use App\Enums\InvitationType;
use App\Models\Invitation;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<Invitation> */
final class InvitationFactory extends Factory
{
    protected $model = Invitation::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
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
