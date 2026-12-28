<?php

namespace App\Http\Controllers\Api\Review;

use App\Actions\Review\RequestAuthorResponse;
use App\Actions\Review\SaveAuthorResponse;
use App\Enums\WorkflowStage;
use App\Http\Requests\Review\SaveAuthorResponseRequest;
use App\Http\Requests\Review\WriteToAuthorsRequest;
use App\Http\Resources\Review\AuthorResponseResource;
use App\Http\Resources\Review\LetterDraft;
use App\Http\Resources\Review\ReviewRoundResource;
use App\Mail\Submissions\AuthorResponseRequested;
use App\Models\Journal;
use App\Models\ReviewRound;
use App\Models\ReviewRoundAuthorResponse;
use App\Models\Submission;
use App\Queries\ReviewRoundQuery;
use App\Submissions\AssignedAuthors;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * What the authors answer to the reviews of a round. There is one answer, or none.
 * Who changes it says which one: it can be another one than on their screen.
 */
final readonly class AuthorResponseController
{
    public function __construct(private SaveAuthorResponse $save) {}

    public function show(Journal $journal, Submission $submission, ReviewRound $reviewRound): AuthorResponseResource
    {
        return $this->describe($reviewRound->authorResponse()->firstOrFail());
    }

    /** By an author. `can.submitAuthorResponse` of the round says whether it is possible. */
    public function store(SaveAuthorResponseRequest $request, Journal $journal, Submission $submission, ReviewRound $reviewRound): JsonResponse
    {
        $response = $this->save->submit($reviewRound, $request->text() ?? [], $request->contributorIds() ?? [], $request->user());

        return $this->describe($response)->response()->setStatusCode(201);
    }

    /** By an editor. */
    public function update(SaveAuthorResponseRequest $request, Journal $journal, Submission $submission, ReviewRound $reviewRound, int $authorResponse): AuthorResponseResource
    {
        $response = $this->find($reviewRound, $authorResponse);
        $this->save->correct($reviewRound, $response, $request->text(), $request->contributorIds(), $request->user());

        return $this->describe($response);
    }

    /** The authors can be asked again afterwards. */
    public function destroy(Request $request, Journal $journal, Submission $submission, ReviewRound $reviewRound, int $authorResponse): Response
    {
        $this->save->delete($reviewRound, $this->find($reviewRound, $authorResponse), $request->user());

        return response()->noContent();
    }

    /** Ask the authors for an answer. */
    public function request(WriteToAuthorsRequest $request, Journal $journal, Submission $submission, ReviewRound $reviewRound, RequestAuthorResponse $ask, ReviewRoundQuery $rounds): ReviewRoundResource
    {
        $ask->handle($reviewRound, $request->user(), $request->letter());

        return $rounds->find($reviewRound);
    }

    /** The text to start with for the email of a request. */
    public function letter(Request $request, Journal $journal, Submission $submission, ReviewRound $reviewRound): JsonResponse
    {
        return response()->json(['data' => LetterDraft::of(
            new AuthorResponseRequested($reviewRound),
            AssignedAuthors::of($submission, WorkflowStage::Review)->all(),
            $request->user(),
            $journal,
        )]);
    }

    public function confirm(Request $request, Journal $journal, Submission $submission, ReviewRound $reviewRound, int $authorResponse): AuthorResponseResource
    {
        return $this->changeConfirmation($request, $this->find($reviewRound, $authorResponse), true);
    }

    public function revertConfirmation(Request $request, Journal $journal, Submission $submission, ReviewRound $reviewRound, int $authorResponse): AuthorResponseResource
    {
        return $this->changeConfirmation($request, $this->find($reviewRound, $authorResponse), false);
    }

    private function changeConfirmation(Request $request, ReviewRoundAuthorResponse $response, bool $confirmed): AuthorResponseResource
    {
        $this->save->confirm($response->reviewRound, $response, $confirmed, $request->user());

        return $this->describe($response);
    }

    private function find(ReviewRound $round, int $id): ReviewRoundAuthorResponse
    {
        return $round->authorResponse()->findOrFail($id);
    }

    private function describe(ReviewRoundAuthorResponse $response): AuthorResponseResource
    {
        return new AuthorResponseResource($response->load(AuthorResponseResource::RELATIONS));
    }
}
