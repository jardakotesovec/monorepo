<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Pkp\Core\Models\OaiResumptionToken;

/** @extends Factory<OaiResumptionToken> */
final class OaiResumptionTokenFactory extends Factory
{
    protected $model = OaiResumptionToken::class;

    public function definition(): array
    {
        return [
            'token' => Str::random(32),
            'expire' => now()->addDay(),
            'record_offset' => 100,
            'params' => ['metadataPrefix' => 'oai_dc'],
        ];
    }

    public function expired(): self
    {
        return $this->state(['expire' => now()->subMinute()]);
    }
}
