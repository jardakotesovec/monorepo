<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SuggestInterestsRequest;
use App\Http\Requests\SuggestUsernameRequest;
use App\Models\Journal;
use App\Queries\InterestSuggestions;
use App\Queries\UsernameSuggestion;
use Illuminate\Http\JsonResponse;

/** What the forms about people offer to choose from. */
final class PeopleLookupController
{
    public function reviewingInterests(SuggestInterestsRequest $request, Journal $journal): JsonResponse
    {
        return response()->json(['data' => InterestSuggestions::find($request->validated('search') ?? '')]);
    }

    /** One that is still free. */
    public function username(SuggestUsernameRequest $request, Journal $journal): JsonResponse
    {
        return response()->json(['data' => [
            'username' => UsernameSuggestion::for($request->validated('givenName'), $request->validated('familyName')),
        ]]);
    }
}
