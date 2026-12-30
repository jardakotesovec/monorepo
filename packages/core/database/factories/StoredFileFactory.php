<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\StoredFile;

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
