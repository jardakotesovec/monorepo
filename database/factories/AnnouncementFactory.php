<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Announcement> */
final class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    public function definition(): array
    {
        return [
            'assoc_id' => Journal::factory(),
            'title' => ['en' => fake()->sentence()],
            'description_short' => ['en' => '<p>'.fake()->sentence().'</p>'],
            'description' => ['en' => '<p>'.fake()->paragraph().'</p>'],
        ];
    }
}
