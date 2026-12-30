<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;

/** @extends Factory<Announcement> */
final class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        return [
            'assoc_id' => Context::factory(),
            'title' => ['en' => fake()->sentence()],
            'description_short' => ['en' => '<p>'.fake()->sentence().'</p>'],
            'description' => ['en' => '<p>'.fake()->paragraph().'</p>'],
        ];
    }
}
