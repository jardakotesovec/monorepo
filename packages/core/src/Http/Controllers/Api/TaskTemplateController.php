<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Http\Requests\ListTaskTemplatesRequest;
use Pkp\Core\Http\Requests\SaveTaskTemplateRequest;
use Pkp\Core\Http\Resources\TaskTemplateResource;
use Pkp\Core\Mail\Submissions\TaskNotice;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\Submission;

/** Prepared tasks and discussions. */
final class TaskTemplateController
{
    /** All of the context, for its settings. Newest first. */
    public function index(ListTaskTemplatesRequest $request, Context $context): AnonymousResourceCollection
    {
        return TaskTemplateResource::collection($this->find($request, $context, null)->each->setRelation('context', $context));
    }

    /** What the texts can contain. It is filled in when somebody begins a task. */
    public function variables(): JsonResponse
    {
        return response()->json(['data' => Variable::describe(TaskNotice::variables())]);
    }

    public function show(Context $context, EditorialTaskTemplate $taskTemplate): TaskTemplateResource
    {
        return new TaskTemplateResource($taskTemplate->load('userGroups', 'context'));
    }

    public function store(SaveTaskTemplateRequest $request, Context $context): JsonResponse
    {
        return $this->save($context->taskTemplates()->make(['include' => false, 'restrict_to_user_groups' => false]), $request)
            ->response()->setStatusCode(201);
    }

    public function update(SaveTaskTemplateRequest $request, Context $context, EditorialTaskTemplate $taskTemplate): TaskTemplateResource
    {
        return $this->save($taskTemplate, $request);
    }

    /** What was made from it stays. */
    public function destroy(Context $context, EditorialTaskTemplate $taskTemplate): Response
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
    public function usable(ListTaskTemplatesRequest $request, Context $context, Submission $submission): JsonResponse
    {
        $user = $request->user();
        $templates = $this->find($request, $context, $user->accessIn($context)->has(ContextPermission::AccessAllSubmissions) ? null : $user->accessIn($context)->userGroupIds);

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
    private function find(ListTaskTemplatesRequest $request, Context $context, ?array $userGroupIds): Collection
    {
        $templates = EditorialTaskTemplate::query()->whereBelongsTo($context)->with('userGroups')->orderByDesc('edit_task_template_id');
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

        return new TaskTemplateResource($template->load('userGroups', 'context'));
    }
}
