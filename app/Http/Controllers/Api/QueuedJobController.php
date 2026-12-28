<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ListRequest;
use App\Http\Resources\QueuedJobResource;
use App\Models\QueuedJob;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Work in the background that has not been done yet. */
final class QueuedJobController
{
    /**
     * What waits in the queue, the next one first. Only a queue in the database
     * can be read; `meta.isQueueReadable` says whether it is one.
     */
    public function __invoke(ListRequest $request): AnonymousResourceCollection
    {
        $isReadable = config('queue.connections.'.config('queue.default').'.driver') === 'database';

        return QueuedJobResource::collection(
            QueuedJob::query()
                ->unless($isReadable, fn (Builder $query) => $query->whereRaw('1 = 0'))
                ->orderBy('available_at')
                ->orderBy('id')
                ->paginate($request->perPage()),
        )->additional(['meta' => ['isQueueReadable' => $isReadable]]);
    }
}
