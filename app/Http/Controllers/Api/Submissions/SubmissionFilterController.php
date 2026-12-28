<?php

namespace App\Http\Controllers\Api\Submissions;

use App\Models\Journal;
use App\Queries\SubmissionFilterOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The choices for the filters of submissions, me/submissions and me/reviewAssignments. */
final class SubmissionFilterController
{
    public function __invoke(Request $request, Journal $journal): JsonResponse
    {
        return response()->json(['data' => new SubmissionFilterOptions($request->user(), $journal)->all()]);
    }
}
