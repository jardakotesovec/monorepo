<?php

namespace Pkp\Core\Dois;

/** Why something did not get a DOI. */
final readonly class DoiProblem
{
    /**
     * @param  string  $type  name of an IdentifiedKind
     * @param  string  $code  stable, for programs; the message is for people
     */
    public function __construct(public string $type, public int $itemId, public string $code, public string $message) {}
}
