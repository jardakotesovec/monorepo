<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\FailedJob;

/** @mixin FailedJob */
final class FailedJobResource extends Resource
{
    public function toArray(Request $request): array
    {
        $obstacle = $this->obstacle();

        return [
            'id' => $this->id,
            'name' => $this->name(),
            'queue' => $this->queue,
            'connection' => $this->connection,
            'failedAt' => $this->failed_at->toIso8601String(),
            'error' => $this->error(),
            // Why it cannot be put into the queue again.
            'obstacle' => $obstacle,
            'can' => ['retry' => $obstacle === null, 'delete' => true],
        ];
    }
}
