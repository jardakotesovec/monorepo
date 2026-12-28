<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserComment;
use App\Models\UserCommentReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UserCommentReport> */
final class UserCommentReportFactory extends Factory
{
    protected $model = UserCommentReport::class;

    public function definition(): array
    {
        return [
            'user_comment_id' => UserComment::factory(),
            'user_id' => User::factory(),
            'note' => fake()->sentence(),
        ];
    }
}
