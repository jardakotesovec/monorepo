<?php

namespace App\Http\Controllers\Api\Publications;

use App\Jobs\ResetRights;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Copyright and licence of all articles of a journal. */
final class RightsController
{
    /** Replace them with what the journal sets now. Takes a while in a large journal, so it is done later. */
    public function reset(Request $request, Journal $journal): Response
    {
        ResetRights::dispatch($journal, $request->user());

        return response()->noContent(202);
    }
}
