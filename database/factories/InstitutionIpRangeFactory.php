<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\InstitutionIpRange;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InstitutionIpRange> */
final class InstitutionIpRangeFactory extends Factory
{
    protected $model = InstitutionIpRange::class;

    public function definition(): array
    {
        return [
            'institution_id' => Institution::factory(),
            ...InstitutionIpRange::fromText(fake()->ipv4())->getAttributes(),
        ];
    }
}
