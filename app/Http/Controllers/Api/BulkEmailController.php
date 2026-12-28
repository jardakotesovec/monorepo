<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\BulkEmailRecipientsRequest;
use App\Http\Requests\SendBulkEmailRequest;
use App\Jobs\SendBulkEmail;
use App\Mail\News\MessageToUser;
use App\Models\Journal;
use App\Queries\Audience;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** A message to everybody with a role. */
final class BulkEmailController
{
    /** How many people a message would go to, with the sender if `copyToSender` asks for a copy. */
    public function recipients(BulkEmailRecipientsRequest $request, Journal $journal): JsonResponse
    {
        return response()->json(['data' => ['count' => $request->recipients()->count() + (int) $request->needsCopy()]]);
    }

    /** 202: the emails leave one after another. */
    public function store(SendBulkEmailRequest $request, Journal $journal): JsonResponse
    {
        $userIds = $request->recipients()->orderBy('user_id')->pluck('user_id');

        if ($userIds->isEmpty()) {
            throw ValidationException::withMessages(['userGroupIds' => __('manager.groups.membership.noUsers')]);
        }

        $copy = $request->needsCopy();
        [$subject, $body] = [$request->validated('subject'), $request->validated('body')];

        $userIds->chunk(Audience::PER_JOB)->each(fn ($ids) => SendBulkEmail::dispatch($journal, $request->userGroupIds(), $ids->values()->all(), $subject, $body));

        if ($copy) {
            Mail::to($request->user())->send(new MessageToUser($journal)->written($subject, $body));
        }

        return response()->json(['data' => ['count' => $userIds->count() + (int) $copy]], 202);
    }
}
