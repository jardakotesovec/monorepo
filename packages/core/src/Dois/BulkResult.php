<?php

namespace Pkp\Core\Dois;

/** What became of an action on many things. One that fails does not stop the others. */
final class BulkResult
{
    /** @var list<array{type: string, id: int}> */
    public private(set) array $processed = [];

    /** @var list<array{type: string, id: int, code: string, message: string}> */
    public private(set) array $failed = [];

    /** @param string $type "submission", or the name of an IdentifiedKind */
    public function succeed(string $type, int $id): void
    {
        $this->processed[] = ['type' => $type, 'id' => $id];
    }

    public function fail(string $type, int $id, string $code, string $message): void
    {
        $this->failed[] = ['type' => $type, 'id' => $id, 'code' => $code, 'message' => $message];
    }
}
