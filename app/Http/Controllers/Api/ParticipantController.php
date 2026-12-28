<?php

namespace App\Http\Controllers\Api;

use App\Actions\Participants\AssignParticipant;
use App\Actions\Participants\RemoveParticipant;
use App\Actions\Participants\UpdateParticipant;
use App\Actions\Tasks\CreateTask;
use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Http\Requests\AssignParticipantRequest;
use App\Http\Requests\ListParticipantCandidatesRequest;
use App\Http\Requests\UpdateParticipantRequest;
use App\Http\Resources\ParticipantCandidateResource;
use App\Http\Resources\ParticipantResource;
use App\Models\EditorialTask;
use App\Models\Journal;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\UserGroup;
use App\Models\UserGroupStage;
use App\Queries\ParticipantCandidates;
use App\Tasks\TaskInput;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Who works on a submission. To write to them begin a discussion, see submissions/{submission}/tasks. */
final class ParticipantController
{
    /** `meta` has the roles in which somebody can be assigned, null if the user cannot do that. */
    public function index(Request $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        $participants = $this->load($submission->stageAssignments()
            // Managers can be reviewers, too.
            ->unless($request->user()->can('viewAuthors', $submission), fn ($query) => $query
                ->whereRelation('userGroup', 'role_id', '!=', Role::Author))
            ->orderBy('stage_assignment_id')->get(), $submission);
        $canAssign = $request->user()->can('create', [StageAssignment::class, $submission]);

        return ParticipantResource::collection($participants)->additional(['meta' => [
            'userGroups' => $canAssign ? $this->userGroups($journal, ListParticipantCandidatesRequest::assignableRoles($request->user(), $submission)) : null,
            'can' => [
                'create' => $canAssign,
                'discuss' => $request->user()->can('create', [EditorialTask::class, $submission]),
                'limitDecisions' => $request->user()->can('limitDecisions', [StageAssignment::class, $submission]),
            ],
        ]]);
    }

    /** With a message a discussion begins, and they get it by email. */
    public function store(AssignParticipantRequest $request, Journal $journal, Submission $submission, AssignParticipant $assign, CreateTask $createTask): JsonResponse
    {
        $group = $request->userGroup();
        $user = $request->person();

        $participant = DB::transaction(function () use ($request, $submission, $assign, $createTask, $group, $user) {
            $participant = $assign->handle($submission, $user, $group, $request->validated('recommendOnly'), $request->validated('canChangeMetadata'), $request->user());

            if ($request->has('message')) {
                $createTask->handle($submission, $this->stageFor($submission, $group), new TaskInput(
                    title: $request->validated('message.title'),
                    text: $request->validated('message.text'),
                    participantIds: array_values(array_unique([$request->user()->id, $user->id])),
                    files: $request->files(),
                    templateId: $request->validated('message.templateId'),
                ), $request->user());
            }

            return $participant;
        });

        return $this->resource($participant, $submission)->response()->setStatusCode(201);
    }

    public function update(UpdateParticipantRequest $request, Journal $journal, Submission $submission, StageAssignment $stageAssignment, UpdateParticipant $update): ParticipantResource
    {
        $update->handle($stageAssignment, $request->user(), $request->validated('recommendOnly'), $request->validated('canChangeMetadata'));

        return $this->resource($stageAssignment, $submission);
    }

    /** Off the submission, and off its tasks and discussions. */
    public function destroy(Request $request, Journal $journal, Submission $submission, StageAssignment $stageAssignment, RemoveParticipant $remove): Response
    {
        $remove->handle($stageAssignment, $request->user());

        return response()->noContent();
    }

    /** Who can be assigned in a role: `?userGroupId=5&search=smith` */
    public function candidates(ListParticipantCandidatesRequest $request, Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        $user = $request->user();
        $candidates = new ParticipantCandidates($submission->setRelation('journal', $journal), $request->userGroup());

        return ParticipantCandidateResource::collection($candidates->paginate(
            $request->validated('search'),
            $user->can('manageUsers', $journal),
            $user->can('assignOneself', [StageAssignment::class, $submission]) ? null : $user,
            $request->perPage(),
        ));
    }

    /**
     * @param  list<int>  $roles
     * @return list<array<string, mixed>>
     */
    private function userGroups(Journal $journal, array $roles): array
    {
        return UserGroup::query()
            ->whereBelongsTo($journal)
            ->whereIn('role_id', $roles)
            ->with('stages')
            ->orderBy('role_id')
            ->orderBy('user_group_id')
            ->get()
            ->map(fn (UserGroup $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'role' => lcfirst($group->role_id->name),
                'stages' => $group->stages
                    ->filter(fn (UserGroupStage $stage) => $stage->stage_id->configured() === $stage->stage_id)
                    ->map(fn (UserGroupStage $stage) => lcfirst($stage->stage_id->name))
                    ->values(),
                // What a new participant may do if nothing else is said.
                'recommendOnly' => $group->role_id->decides() ? $group->recommend_only : null,
                // Null if there is no choice: managers always can.
                'canChangeMetadata' => $group->role_id === Role::Manager ? null : $group->permit_metadata_edit,
            ])
            ->all();
    }

    /** The present stage, or the first one in which they work. */
    private function stageFor(Submission $submission, UserGroup $group): WorkflowStage
    {
        $stages = $group->stages->map(fn (UserGroupStage $stage) => $stage->stage_id)->sortBy(fn (WorkflowStage $stage) => $stage->value);
        $present = $submission->stage_id->configured();

        return $stages->contains($present) ? $present : $stages->first() ?? $present;
    }

    private function resource(StageAssignment $participant, Submission $submission): ParticipantResource
    {
        return new ParticipantResource($this->load(new Collection([$participant]), $submission)->sole());
    }

    /**
     * @param  Collection<int, StageAssignment>  $participants
     * @return Collection<int, StageAssignment>
     */
    private function load(Collection $participants, Submission $submission): Collection
    {
        return $participants
            ->load(['userGroup.stages', 'user.memberships' => fn ($memberships) => $memberships->active()->with('userGroup')])
            ->each->setRelation('submission', $submission);
    }
}
