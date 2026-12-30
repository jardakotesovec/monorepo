<?php

namespace Pkp\Core\Website\Blocks;

/** A chosen block that has something to show: `<x-shown-block :$block />`. */
final readonly class ShownBlock
{
    /** @param array<string, mixed> $data */
    public function __construct(public string $key, public string $view, public array $data) {}
}
