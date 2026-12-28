<?php

namespace Example;

final readonly class ExampleEvent
{
    public function __construct(public string $text) {}
}
