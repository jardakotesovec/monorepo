<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\QueuedJob;

/** @mixin QueuedJob */
final class QueuedJobResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name(),
            'queue' => $this->queue,
            'attempts' => $this->attempts,
            'isRunning' => $this->reserved_at !== null,
            'createdAt' => $this->created_at->toIso8601String(),
            'availableAt' => $this->available_at->toIso8601String(),
        ];
    }
}
