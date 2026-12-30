<?php

namespace Pkp\Core\Mail\Variables;

use Pkp\Core\Mail\Concerns\FormatsValues;
use Pkp\Core\Models\Context;

/** What the texts of emails can say about one thing. The public methods with the attribute Variable are the values. */
abstract class Variables
{
    use FormatsValues;

    public function __construct(private readonly ?Context $context) {}

    protected function context(): ?Context
    {
        return $this->context;
    }
}
