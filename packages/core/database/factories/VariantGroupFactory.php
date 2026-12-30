<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\VariantGroup;

/** @extends Factory<VariantGroup> */
final class VariantGroupFactory extends Factory
{
    protected $model = VariantGroup::class;

    public function definition(): array
    {
        return [];
    }
}
