<?php

namespace Pkp\Core\Http\Controllers\Api\Submissions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\SubmissionFilterOptions;

/** The choices for the filters of submissions, me/submissions and me/reviewAssignments. */
final class SubmissionFilterController
{
    public function __invoke(Request $request, Context $context): JsonResponse
    {
        return response()->json(['data' => new SubmissionFilterOptions($request->user(), $context)->all()]);
    }
}
