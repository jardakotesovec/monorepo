<?php

namespace Database\Factories;

use App\Models\InstalledVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InstalledVersion> */
final class InstalledVersionFactory extends Factory
{
    protected $model = InstalledVersion::class;

    public function definition(): array
    {
        return [
            'major' => 3,
            'minor' => 6,
            'revision' => 0,
            'build' => 0,
            'current' => true,
            'product_type' => 'core',
            'product' => 'ojs2',
        ];
    }
}
