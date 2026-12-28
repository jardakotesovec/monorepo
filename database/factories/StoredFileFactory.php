<?php

namespace Database\Factories;

use App\Models\StoredFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StoredFile> */
final class StoredFileFactory extends Factory
{
    protected $model = StoredFile::class;

    public function definition(): array
    {
        return [
            'path' => 'journals/1/articles/1/'.fake()->unique()->lexify('????????????').'.pdf',
            'mimetype' => 'application/pdf',
        ];
    }
}
