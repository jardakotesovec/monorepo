<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;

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
