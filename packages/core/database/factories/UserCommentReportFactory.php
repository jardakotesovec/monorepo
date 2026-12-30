<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;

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
