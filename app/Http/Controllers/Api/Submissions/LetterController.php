<?php

namespace App\Http\Controllers\Api\Submissions;

use App\Enums\EmailLogEvent;
use App\Http\Resources\Submissions\LetterResource;
use App\Models\EmailLogEntry;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** What the editors wrote to the signed-in author about the submission, e.g. with a decision. */
final class LetterController
{
    public function __invoke(Request $request, Journal $journal, Submission $submission): AnonymousResourceCollection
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
