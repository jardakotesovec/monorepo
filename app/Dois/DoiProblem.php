<?php

namespace App\Dois;

use App\Enums\DoiType;

/** Why something did not get a DOI. */
final readonly class DoiProblem
{
    /** @param string $code stable, for programs; the message is for people */
    public function __construct(public DoiType $type, public int $itemId, public string $code, public string $message) {}
}
