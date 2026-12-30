<?php

namespace Pkp\Core\Usage;

final readonly class Location
{
    public function __construct(
        public ?string $country = null,
        public ?string $region = null,
        public ?string $city = null,
    ) {}
}
