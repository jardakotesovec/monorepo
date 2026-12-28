<?php

namespace App\Website\Blocks;

/** A chosen block that has something to show: `@include($block->view, $block->data)`. */
final readonly class ShownBlock
{
    /** @param array<string, mixed> $data */
    public function __construct(public string $key, public string $view, public array $data) {}
}
