<?php

namespace Database\Factories;

use App\Models\AnnouncementType;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AnnouncementType> */
final class AnnouncementTypeFactory extends Factory
{
    protected $model = AnnouncementType::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'name' => ['en' => fake()->words(2, true)],
        ];
    }
}
