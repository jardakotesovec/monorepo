<?php

namespace App\Http\Controllers\Api\Subscriptions;

use App\Http\Requests\Subscriptions\ListSubscribersRequest;
use App\Http\Resources\Subscriptions\SubscriptionResource;
use Illuminate\Http\JsonResponse;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\UserList;

/** Who can get a subscription. Subscription managers do not have access to the list of users. */
final class SubscriberController
{
    public function __invoke(ListSubscribersRequest $request, Journal $journal): JsonResponse
    {
        $users = new UserList($journal, disabled: false, search: $request->validated('search'), byAddress: true, sort: 'name')->paginate($request->perPage());

        return response()->json(['data' => array_map(fn (User $user) => SubscriptionResource::user($user), $users->items())]);
    }
}
