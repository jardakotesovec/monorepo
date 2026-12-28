<?php

namespace App\Http\Controllers\Api;

use App\Access\SubmissionPermission;
use App\Actions\Decisions\RecordDecision;
use App\Decisions\DecisionOptions;
use App\Decisions\PossibleDecision;
use App\Enums\DecisionType;
use App\Enums\WorkflowStage;
use App\Http\Requests\RecordDecisionRequest;
use App\Http\Resources\DecisionResource;
use App\Http\Resources\DecisionStepsResource;
use App\Http\Resources\PossibleDecisionResource;
use App\Models\Decision;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** What the editors decided about a submission, and what they can decide now. */
final class DecisionController
{
    /** What was decided so far, newest first. Recommendations are for those who decide, and one's own. */
    public function index(Request $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        $access = $request->user()->accessTo($submission);
        $decisions = $submission->decisions()
            ->unless($access->has(SubmissionPermission::Decide, WorkflowStage::Review), fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->recommendations(false)
                ->when($access->isEditorial(), fn (Builder $query) => $query->orWhere('editor_id', $request->user()->id))))
            ->with('editor')
            ->newestFirst()
            ->get();

        return DecisionResource::collection($decisions->each->setRelation('submission', $submission));
    }

    /** What the user can decide or recommend in the present stage. Empty if nothing. */
    public function possible(Request $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return PossibleDecisionResource::collection(DecisionOptions::of($request->user(), $submission));
    }

    /**
     * What belongs to one of them: whom to tell, with templates and their
     * variables, which files to take along, whether to ask for a fee. With
     * `?reviewRoundId=5` it is refused if that round is over.
     */
    public function steps(Request $request, Journal $journal, Submission $submission, string $type): DecisionStepsResource
    {
        $type = array_find(DecisionType::cases(), fn (DecisionType $case) => Str::camel($case->name) === $type) ?? abort(404);
        $request->validate(['reviewRoundId' => ['nullable', 'integer']]);
        Gate::authorize('create', [Decision::class, $submission, $type]);

        $possible = new PossibleDecision($submission->loadMissing('currentPublication'), $type);
        $possible->assertPossible($request->has('reviewRoundId') ? $request->integer('reviewRoundId') : null);

        return new DecisionStepsResource($possible);
    }

    /** Decide. Emails, files and the fee are part of it: everything happens or nothing. */
    public function store(RecordDecisionRequest $request, Journal $journal, Submission $submission, RecordDecision $record): JsonResponse
    {
        $possible = $request->possible();
        $decision = $record->handle($submission, $possible->type, $request->user(), $request->details());

        return new DecisionResource($decision->load('editor')->setRelation('submission', $submission))->response()->setStatusCode(201);
    }
}
