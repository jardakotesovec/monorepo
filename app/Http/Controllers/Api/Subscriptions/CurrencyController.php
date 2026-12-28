<?php

namespace App\Http\Controllers\Api\Subscriptions;

use App\Localization\CurrencyNames;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;

/** What a subscription can be paid in. The default is the currency of the journal. */
final class CurrencyController
{
    public function __invoke(Journal $journal): JsonResponse
    {
        return response()->json(['data' => CurrencyNames::all($journal->currency), 'meta' => ['default' => $journal->currency]]);
    }
}
