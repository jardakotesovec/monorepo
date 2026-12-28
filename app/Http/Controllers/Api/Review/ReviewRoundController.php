<?php

namespace App\Http\Controllers\Api\Review;

use App\Enums\FileStage;
use App\Enums\Role;
use App\Http\Requests\Review\ShowNewAssignmentRequest;
use App\Http\Resources\Review\NewReviewAssignmentResource;
use App\Http\Resources\Review\ReviewRoundResource;
use App\Models\Journal;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Queries\ReviewRoundQuery;
use App\Queries\SubmissionFileQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The rounds of review of a submission. */
final readonly class ReviewRoundController
{
    public function __construct(private ReviewRoundQuery $rounds) {}

    /** The first round first. */
    public function index(Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return ReviewRoundResource::collection($this->rounds->of($submission)->values());
    }

    public function show(Journal $journal, Submission $submission, ReviewRound $reviewRound): ReviewRoundResource
    {
        return $this->rounds->find($reviewRound->setRelation('submission', $submission));
    }

    /**
     * What a new review assignment starts with: dates, method and form as the
     * journal has set them, and what can be chosen instead. With `reviewerId`
     * also the email to this person.
     */
    public function newAssignment(ShowNewAssignmentRequest $request, Journal $journal, Submission $submission, ReviewRound $reviewRound): NewReviewAssignmentResource
    {
        $journal->load([
            'reviewForms' => fn ($forms) => $forms->active(),
            'userGroups' => fn ($groups) => $groups->where('role_id', Role::Reviewer)->orderBy('user_group_id'),
        ]);
        $submission->setRelation('journal', $journal)->load('currentPublication.section.reviewForm');
        $reviewRound->setRelation('submission', $submission)
            ->load(['files' => fn ($files) => $files->inStage(FileStage::ReviewFile)->with(SubmissionFileQuery::relations())->orderBy('submission_files.submission_file_id')])
            ->files->each->setRelation('submission', $submission);

        return new NewReviewAssignmentResource($reviewRound, $request->reviewer());
    }
}
