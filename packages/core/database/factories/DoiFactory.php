<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;

/** @extends Factory<Doi> */
final class DoiFactory extends Factory
{
    protected $model = Doi::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'doi' => '10.1234/'.fake()->unique()->lexify('????????'),
        ];
    }
}
