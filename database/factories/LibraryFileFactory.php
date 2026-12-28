<?php

namespace Database\Factories;

use App\Enums\LibraryFileType;
use App\Models\Journal;
use App\Models\LibraryFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LibraryFile> */
final class LibraryFileFactory extends Factory
{
    protected $model = LibraryFile::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'file_name' => fake()->unique()->lexify('????????????').'.pdf',
            'original_file_name' => fake()->word().'.pdf',
            'file_type' => 'application/pdf',
            'file_size' => 1024,
            'type' => LibraryFileType::Other,
            'name' => ['en' => fake()->words(2, true)],
        ];
    }
}
