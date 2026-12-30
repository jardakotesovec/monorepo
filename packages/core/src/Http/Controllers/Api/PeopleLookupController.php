<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Http\Requests\SuggestInterestsRequest;
use Pkp\Core\Http\Requests\SuggestUsernameRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\InterestSuggestions;
use Pkp\Core\Queries\UsernameSuggestion;

/** What the forms about people offer to choose from. */
final class PeopleLookupController
{
    public function reviewingInterests(SuggestInterestsRequest $request, Context $context): JsonResponse
    {
        return response()->json(['data' => InterestSuggestions::find($request->validated('search') ?? '')]);
    }

    /** One that is still free. */
    public function username(SuggestUsernameRequest $request, Context $context): JsonResponse
    {
        return response()->json(['data' => [
            'username' => UsernameSuggestion::for($request->validated('givenName'), $request->validated('familyName')),
        ]]);
    }
}
