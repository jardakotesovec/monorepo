<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\UpdateBookSettingsRequest;
use Pkp\Core\Http\Resources\Submissions\SubmissionResource;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\SubmissionQuery;

/** What an editor sets for a book as a whole. */
final class BookController
{
    public function update(UpdateBookSettingsRequest $request, Press $press, Submission $submission, SubmissionQuery $query): SubmissionResource
    {
        $submission->fill($request->changes())->save();

        return new SubmissionResource($query->complete($submission->fresh()->setRelation('context', $press), $request->user()));
    }
}
