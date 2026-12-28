<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\ToolRun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ToolRun> */
final class ToolRunFactory extends Factory
{
    protected $model = ToolRun::class;

    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'user_id' => User::factory(),
            'tool' => 'native',
            'operation' => 'articles',
        ];
    }
}
