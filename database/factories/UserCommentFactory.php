<?php

namespace Database\Factories;

use App\Models\Publication;
use App\Models\User;
use App\Models\UserComment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserComment> */
final class UserCommentFactory extends Factory
{
    protected $model = UserComment::class;

    public function definition(): array
    {
        return [
            'publication_id' => Publication::factory(),
            'context_id' => fn (array $attributes) => Publication::with('submission')->findOrFail($attributes['publication_id'])->submission->context_id,
            'user_id' => User::factory(),
            'comment_text' => '<p>'.fake()->paragraph().'</p>',
        ];
    }

    public function approved(): static
    {
        return $this->state(['is_approved' => true, 'approved_at' => now()]);
    }
}
