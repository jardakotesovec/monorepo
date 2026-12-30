<?php

namespace Pkp\Core\Http\Controllers\Api\Review;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Enums\Role;
use Pkp\Core\Http\Requests\Review\ShowNewAssignmentRequest;
use Pkp\Core\Http\Resources\Review\NewReviewAssignmentResource;
use Pkp\Core\Http\Resources\Review\ReviewRoundResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\ReviewRoundQuery;
use Pkp\Core\Queries\SubmissionFileQuery;

/** The rounds of review of a submission. */
final readonly class ReviewRoundController
{
    public function __construct(private ReviewRoundQuery $rounds) {}

    /** The first round first. */
    public function index(Context $context, Submission $submission): AnonymousResourceCollection
    {
        return ReviewRoundResource::collection($this->rounds->of($submission)->filter(fn (ReviewRoundResource $round) => Gate::allows('view', $round->resource))->values());
    }

    public function show(Context $context, Submission $submission, ReviewRound $reviewRound): ReviewRoundResource
    {
        return $this->rounds->find($reviewRound->setRelation('submission', $submission));
    }

    /**
     * What a new review assignment starts with: dates, method and form as the
     * context has set them, and what can be chosen instead. With `reviewerId`
     * also the email to this person.
     */
    public function newAssignment(ShowNewAssignmentRequest $request, Context $context, Submission $submission, ReviewRound $reviewRound): NewReviewAssignmentResource
    {
        $context->load([
            'reviewForms' => fn ($forms) => $forms->active(),
            'userGroups' => fn ($groups) => $groups->where('role_id', Role::Reviewer)->whereRelation('stages', 'stage_id', $reviewRound->stage_id)->orderBy('user_group_id'),
        ]);
        $submission->setRelation('context', $context)->load('currentPublication.section.reviewForm');
        $reviewRound->setRelation('submission', $submission)
            ->load(['files' => fn ($files) => $files->inStage($reviewRound->stage_id->filesForReview())->with(SubmissionFileQuery::relations())->orderBy('submission_files.submission_file_id')])
            ->files->each->setRelation('submission', $submission);

        return new NewReviewAssignmentResource($reviewRound, $request->reviewer());
    }
}
