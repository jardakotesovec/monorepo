<?php

namespace App\Http\Controllers\Api;

use App\Activity\EventChanges;
use App\Http\Requests\ListRequest;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\EmailLogEntryResource;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Queries\SubmissionActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** What happened to a submission, and the emails that were sent about it. */
final class SubmissionActivityController
{
    /** What happened to the submission and which emails were sent about it, newest first. */
    public function index(ListRequest $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return ActivityResource::collection(new SubmissionActivity($submission, $request->user())->paginate($request->perPage()));
    }

    /** What happened to one file, newest first and not in pages. */
    public function file(Request $request, Journal $journal, Submission $submission, SubmissionFile $file): AnonymousResourceCollection
    {
        return ActivityResource::collection(new SubmissionActivity($submission, $request->user())->ofFile($file));
    }

    /** An email as it was sent, without the keys in its links. */
    public function email(Request $request, Journal $journal, Submission $submission, int $email): EmailLogEntryResource
    {
        return new EmailLogEntryResource(new SubmissionActivity($submission, $request->user())->findEmail($email) ?? abort(404));
    }

    /** What an event changed, for those that have `hasChanges`. The values are rich text. */
    public function changes(Request $request, Journal $journal, Submission $submission, int $event): JsonResponse
    {
        $entry = new SubmissionActivity($submission, $request->user())->findEvent($event) ?? abort(404);

        return response()->json(['data' => EventChanges::of($entry)]);
    }
}
