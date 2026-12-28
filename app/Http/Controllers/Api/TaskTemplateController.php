<?php

namespace App\Http\Controllers\Api;

use App\Access\JournalPermission;
use App\Http\Requests\ListTaskTemplatesRequest;
use App\Http\Requests\SaveTaskTemplateRequest;
use App\Http\Resources\TaskTemplateResource;
use App\Mail\Submissions\TaskNotice;
use App\Mail\Variable;
use App\Models\EditorialTaskTemplate;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** Prepared tasks and discussions. */
final class TaskTemplateController
{
    /** All of the journal, for its settings. Newest first. */
    public function index(ListTaskTemplatesRequest $request, Journal $journal): AnonymousResourceCollection
    {
        return TaskTemplateResource::collection($this->find($request, $journal, null)->each->setRelation('journal', $journal));
    }

    /** What the texts can contain. It is filled in when somebody begins a task. */
    public function variables(): JsonResponse
    {
        return response()->json(['data' => Variable::describe(TaskNotice::variables())]);
    }

    public function show(Journal $journal, EditorialTaskTemplate $taskTemplate): TaskTemplateResource
    {
        return new TaskTemplateResource($taskTemplate->load('userGroups', 'journal'));
    }

    public function store(SaveTaskTemplateRequest $request, Journal $journal): JsonResponse
    {
        return $this->save($journal->taskTemplates()->make(['include' => false, 'restrict_to_user_groups' => false]), $request)
            ->response()->setStatusCode(201);
    }

    public function update(SaveTaskTemplateRequest $request, Journal $journal, EditorialTaskTemplate $taskTemplate): TaskTemplateResource
    {
        return $this->save($taskTemplate, $request);
    }

    /** What was made from it stays. */
    public function destroy(Journal $journal, EditorialTaskTemplate $taskTemplate): Response
    {
        $taskTemplate->delete();

        return response()->noContent();
    }

    /**
     * Those that the user can begin a task with in this submission, with the
     * due date. Who can use a template says nothing about who shall take part.
     *
     * Placeholders stay in the text until the task is saved.
     */
    public function usable(ListTaskTemplatesRequest $request, Journal $journal, Submission $submission): JsonResponse
    {
        $user = $request->user();
        $templates = $this->find($request, $journal, $user->accessIn($journal)->has(JournalPermission::AccessAllSubmissions) ? null : $user->accessIn($journal)->userGroupIds);

        // "Assign Editor" and other requests to the team are not for authors and reviewers to send.
        if (! $user->accessTo($submission)->isEditorial()) {
            $templates = $templates->filter(fn (EditorialTaskTemplate $template) => $template->request() === null);
        }

        return response()->json(['data' => $templates->values()->map(fn (EditorialTaskTemplate $template) => [
            'id' => $template->id,
            'type' => lcfirst($template->type->name),
            'stage' => lcfirst($template->stage_id->name),
            'title' => $template->title->best(),
            'text' => $template->description->best(),
            'dueDate' => $template->due_interval ? today()->add($template->due_interval->interval())->toDateString() : null,
        ])]);
    }

    /**
     * @param  list<int>|null  $userGroupIds  those that somebody with these roles can use, null for all
     * @return Collection<int, EditorialTaskTemplate>
     */
    private function find(ListTaskTemplatesRequest $request, Journal $journal, ?array $userGroupIds): Collection
    {
        $templates = EditorialTaskTemplate::query()->whereBelongsTo($journal)->with('userGroups')->orderByDesc('edit_task_template_id');
        $request->filter($templates);

        if ($userGroupIds !== null) {
            $templates->usableBy($userGroupIds);
        }

        return $templates->get();
    }

    private function save(EditorialTaskTemplate $template, SaveTaskTemplateRequest $request): TaskTemplateResource
    {
        DB::transaction(function () use ($template, $request) {
            $template->patch($request->changes());
            $template->save();

            if ($request->userGroupIds() !== null) {
                $template->userGroups()->sync($request->userGroupIds());
            }
        });

        return new TaskTemplateResource($template->load('userGroups', 'journal'));
    }
}
