<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Http\Requests\BulkEmailRecipientsRequest;
use Pkp\Core\Http\Requests\SendBulkEmailRequest;
use Pkp\Core\Jobs\SendBulkEmail;
use Pkp\Core\Mail\News\MessageToUser;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\Audience;

/** A message to everybody with a role. */
final class BulkEmailController
{
    /** How many people a message would go to, with the sender if `copyToSender` asks for a copy. */
    public function recipients(BulkEmailRecipientsRequest $request, Context $context): JsonResponse
    {
        return response()->json(['data' => ['count' => $request->recipients()->count() + (int) $request->needsCopy()]]);
    }

    /** 202: the emails leave one after another. */
    public function store(SendBulkEmailRequest $request, Context $context): JsonResponse
    {
        $userIds = $request->recipients()->orderBy('user_id')->pluck('user_id');

        if ($userIds->isEmpty()) {
            throw ValidationException::withMessages(['userGroupIds' => __('manager.groups.membership.noUsers')]);
        }

        $copy = $request->needsCopy();
        [$subject, $body] = [$request->validated('subject'), $request->validated('body')];

        $userIds->chunk(Audience::PER_JOB)->each(fn ($ids) => SendBulkEmail::dispatch($context, $request->userGroupIds(), $ids->values()->all(), $subject, $body));

        if ($copy) {
            Mail::to($request->user())->send(new MessageToUser($context)->written($subject, $body));
        }

        return response()->json(['data' => ['count' => $userIds->count() + (int) $copy]], 202);
    }
}
