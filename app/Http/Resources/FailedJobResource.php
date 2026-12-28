<?php

namespace App\Http\Resources;

use App\Models\FailedJob;
use Illuminate\Http\Request;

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
