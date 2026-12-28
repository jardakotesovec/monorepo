<?php

namespace App\Mail\Variables;

use App\Mail\Concerns\FormatsValues;
use App\Models\Journal;

/** What the texts of emails can say about one thing. The public methods with the attribute Variable are the values. */
abstract class Variables
{
    use FormatsValues;

    public function __construct(private readonly ?Journal $journal) {}

    protected function journal(): ?Journal
    {
        return $this->journal;
    }
}
