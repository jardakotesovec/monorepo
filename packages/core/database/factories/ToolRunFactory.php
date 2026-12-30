<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;

/** @extends Factory<ToolRun> */
final class ToolRunFactory extends Factory
{
    protected $model = ToolRun::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'user_id' => User::factory(),
            'tool' => 'native',
            'operation' => 'submissions',
        ];
    }
}
