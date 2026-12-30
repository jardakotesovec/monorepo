<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;

/** @extends Factory<ReviewComment> */
final class ReviewCommentFactory extends Factory
{
    protected $model = ReviewComment::class;

    public function definition(): array
    {
        return [
            'assoc_id' => ReviewAssignment::factory(),
            'submission_id' => fn (array $attributes) => ReviewAssignment::find($attributes['assoc_id'])->submission_id,
            'author_id' => fn (array $attributes) => ReviewAssignment::find($attributes['assoc_id'])->reviewer_id,
            'comments' => '<p>'.fake()->sentence().'</p>',
            'viewable' => true,
        ];
    }
}
