<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Jobs\ResetRights;
use Pkp\Core\Models\Context;

/** Copyright and licence of all articles of a context. */
final class RightsController
{
    /** Replace them with what the context sets now. Takes a while in a large context, so it is done later. */
    public function reset(Request $request, Context $context): Response
    {
        ResetRights::dispatch($context, $request->user());

        return response()->noContent(202);
    }
}
