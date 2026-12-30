<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

/** @extends Factory<TemporaryFile> */
final class TemporaryFileFactory extends Factory
{
    protected $model = TemporaryFile::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'file_name' => fake()->unique()->lexify('????????????').'.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'original_file_name' => fake()->word().'.pdf',
        ];
    }
}
