<?php

namespace Pkp\Core\Http\Controllers\Api\Submissions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Http\Resources\Submissions\LetterResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\Submission;

/** What the editors wrote to the signed-in author about the submission, e.g. with a decision. */
final class LetterController
{
    public function __invoke(Request $request, Context $context, Submission $submission): AnonymousResourceCollection
    {
        return LetterResource::collection(
            EmailLogEntry::query()
                ->whereMorphedTo('owner', $submission)
                ->where('event_type', EmailLogEvent::EditorToAuthor)
                ->whereHas('recipientUsers', fn (Builder $users) => $users->whereKey($request->user()->id))
                ->latest('date_sent')->latest('log_id')
                ->get(),
        );
    }
}
