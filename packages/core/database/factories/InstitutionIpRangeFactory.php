<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;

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
