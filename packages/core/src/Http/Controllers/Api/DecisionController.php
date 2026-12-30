<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Actions\Decisions\RecordDecision;
use Pkp\Core\Decisions\DecisionOptions;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Decisions\PossibleDecision;
use Pkp\Core\Http\Requests\RecordDecisionRequest;
use Pkp\Core\Http\Resources\DecisionResource;
use Pkp\Core\Http\Resources\DecisionStepsResource;
use Pkp\Core\Http\Resources\PossibleDecisionResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Submission;

/** What the editors decided about a submission, and what they can decide now. */
final class DecisionController
{
    /** What was decided so far, newest first. Recommendations are for those who decide, and one's own. */
    public function index(Request $request, Context $context, Submission $submission): AnonymousResourceCollection
    {
        $access = $request->user()->accessTo($submission);
        $decisions = $submission->decisions()
            ->unless($access->hasInReview(SubmissionPermission::Decide), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->recommendations(false)
                ->when($access->isEditorial(), fn (Builder $query) => $query->orWhere('editor_id', $request->user()->id))))
            ->with('editor')
            ->newestFirst()
            ->get();

        return DecisionResource::collection($decisions->each->setRelation('submission', $submission));
    }

    /** What the user can decide or recommend in the present stage. Empty if nothing. */
    public function possible(Request $request, Context $context, Submission $submission): AnonymousResourceCollection
    {
        return PossibleDecisionResource::collection(DecisionOptions::of($request->user(), $submission));
    }

    /**
     * What belongs to one of them: whom to tell, with templates and their
     * variables, which files to take along, whether to ask for a fee. With
     * `?reviewRoundId=5` it is refused if that round is over.
     */
    public function steps(Request $request, Context $context, Submission $submission, string $type, Decisions $decisions): DecisionStepsResource
    {
        $type = $decisions->named($type) ?? abort(404);
        $request->validate(['reviewRoundId' => ['nullable', 'integer']]);
        Gate::authorize('create', [Decision::class, $submission, $type]);

        $possible = new PossibleDecision($submission->loadMissing('currentPublication'), $type);
        $possible->assertPossible($request->has('reviewRoundId') ? $request->integer('reviewRoundId') : null);

        return new DecisionStepsResource($possible);
    }

    /** Decide. Emails, files and the fee are part of it: everything happens or nothing. */
    public function store(RecordDecisionRequest $request, Context $context, Submission $submission, RecordDecision $record): JsonResponse
    {
        $possible = $request->possible();
        $decision = $record->handle($submission, $possible->type, $request->user(), $request->details());

        return new DecisionResource($decision->load('editor')->setRelation('submission', $submission))->response()->setStatusCode(201);
    }
}
