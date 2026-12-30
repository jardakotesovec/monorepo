<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\LibraryFileType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\LibraryFile;

/** @extends Factory<LibraryFile> */
final class LibraryFileFactory extends Factory
{
    protected $model = LibraryFile::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'file_name' => fake()->unique()->lexify('????????????').'.pdf',
            'original_file_name' => fake()->word().'.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'type' => LibraryFileType::Other,
            'name' => ['en' => fake()->words(2, true)],
        ];
    }
}
