<?php

namespace App\Http\Controllers\Api\Subscriptions;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Localization\CurrencyNames;
use Pkp\Core\Models\Context as Journal;

/** What a subscription can be paid in. The default is the currency of the journal. */
final class CurrencyController
{
    public function __invoke(Journal $journal): JsonResponse
    {
        return response()->json(['data' => CurrencyNames::all($journal->currency), 'meta' => ['default' => $journal->currency]]);
    }
}
