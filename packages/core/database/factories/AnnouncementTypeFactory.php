<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Context;

/** @extends Factory<AnnouncementType> */
final class AnnouncementTypeFactory extends Factory
{
    protected $model = AnnouncementType::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'name' => ['en' => fake()->words(2, true)],
        ];
    }
}
