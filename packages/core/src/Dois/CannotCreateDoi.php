<?php

namespace Pkp\Core\Dois;

use RuntimeException;

final class CannotCreateDoi extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }
}
