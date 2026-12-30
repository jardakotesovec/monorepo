<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Actions\Tasks\AddMessage;
use Pkp\Core\Actions\Tasks\ChangeTaskState;
use Pkp\Core\Actions\Tasks\CreateTask;
use Pkp\Core\Actions\Tasks\DeleteTask;
use Pkp\Core\Actions\Tasks\UpdateTask;
use Pkp\Core\Activity\LoggedFiles;
use Pkp\Core\Http\Requests\AddMessageRequest;
use Pkp\Core\Http\Requests\ListTasksRequest;
use Pkp\Core\Http\Requests\SaveTaskRequest;
use Pkp\Core\Http\Resources\ActivityResource;
use Pkp\Core\Http\Resources\TaskPersonResource;
use Pkp\Core\Http\Resources\TaskResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\SubmissionFileQuery;
use Pkp\Core\Tasks\TaskPeople;

/** Tasks and discussions of a submission. */
final class TaskController
{
    /** Those that the user may see, oldest first and without their messages. `?stage=review` */
    public function index(ListTasksRequest $request, Context $context, Submission $submission): JsonResponse
    {
        $user = $request->user();
        $access = $user->accessTo($submission);

        $tasks = $submission->tasks()
            ->when($request->stage(), fn (Builder $tasks, $stage) => $tasks->where('stage_id', $stage))
            // All where the user manages them, and one's own in the stages where the user can discuss.
            ->where(fn (Builder $tasks) => $tasks
                ->whereIn('stage_id', $access->stagesWith(SubmissionPermission::ManageDiscussions))
                ->orWhere(fn (Builder $tasks) => $tasks
                    ->whereIn('stage_id', $access->stagesWith(SubmissionPermission::Discuss))
                    ->whereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id))))
            ->orderBy('seq')
            ->orderBy('edit_task_id')
            ->get();

        $people = new TaskPeople($submission, $user);
        $this->load($tasks, $submission);

        return response()->json(['data' => $tasks->map(fn (EditorialTask $task) => new TaskResource($task, $people))]);
    }

    /** With its messages. */
    public function show(Request $request, Context $context, Submission $submission, EditorialTask $task): TaskResource
    {
        $this->load(new Collection([$task]), $submission);
        $task->load(['notes.user', 'notes.files' => fn ($files) => $files->with(SubmissionFileQuery::relations())->orderBy('submission_file_id')]);
        $task->notes->each(fn (Note $note) => $note->files->each(fn (SubmissionFile $file) => $file->setRelation('submission', $submission)));

        return new TaskResource($task, new TaskPeople($submission, $request->user()));
    }

    public function store(SaveTaskRequest $request, Context $context, Submission $submission, CreateTask $create): JsonResponse
    {
        $task = $create->handle($submission, $request->stage(), $request->details(), $request->user());

        return $this->show($request, $context, $submission, $task->refresh())->response()->setStatusCode(201);
    }

    /** With `text` the first message. Whoever is new in `participantIds` gets it by email. */
    public function update(SaveTaskRequest $request, Context $context, Submission $submission, EditorialTask $task, UpdateTask $update): TaskResource
    {
        $update->handle($task->setRelation('submission', $submission), $request->user(), ...$request->changesOfTask());

        return $this->show($request, $context, $submission, $task->refresh());
    }

    public function destroy(Request $request, Context $context, Submission $submission, EditorialTask $task, DeleteTask $delete): Response
    {
        $delete->handle($task->setRelation('submission', $submission), $request->user());

        return response()->noContent();
    }

    public function start(Request $request, Context $context, Submission $submission, EditorialTask $task, ChangeTaskState $change): TaskResource
    {
        $change->start($task->setRelation('submission', $submission), $request->user());

        return $this->show($request, $context, $submission, $task);
    }

    /** Done with it. It can still be read and answered. */
    public function close(Request $request, Context $context, Submission $submission, EditorialTask $task, ChangeTaskState $change): TaskResource
    {
        $change->close($task->setRelation('submission', $submission), $request->user());

        return $this->show($request, $context, $submission, $task);
    }

    public function reopen(Request $request, Context $context, Submission $submission, EditorialTask $task, ChangeTaskState $change): TaskResource
    {
        $change->reopen($task->setRelation('submission', $submission), $request->user());

        return $this->show($request, $context, $submission, $task);
    }

    /** What happened to it, newest first. */
    public function activity(Request $request, Context $context, Submission $submission, EditorialTask $task): AnonymousResourceCollection
    {
        $entries = $task->eventLog()->with(['user', 'impersonatedUser'])->orderByDesc('log_id')->get();
        LoggedFiles::load($entries, $request->user());

        return ActivityResource::collection($entries);
    }

    /** Answer. The others who take part are told. */
    public function addMessage(AddMessageRequest $request, Context $context, Submission $submission, EditorialTask $task, AddMessage $add): JsonResponse
    {
        $add->handle($task->setRelation('submission', $submission), $request->user(), $request->validated('text'), $request->files());

        return $this->show($request, $context, $submission, $task->refresh())->response()->setStatusCode(201);
    }

    public function destroyMessage(Request $request, Context $context, Submission $submission, EditorialTask $task, Note $note, DeleteTask $delete): Response
    {
        $delete->message($task->setRelation('submission', $submission), $note, $request->user());

        return response()->noContent();
    }

    /** Whom the user can add to a task in this stage, the user first: `?stage=review` */
    public function candidates(ListTasksRequest $request, Context $context, Submission $submission): JsonResponse
    {
        $people = new TaskPeople($submission, $request->user());
        $stage = $request->stage() ?? $submission->stage_id->configured();

        abort_unless($request->user()->accessTo($submission)->has(SubmissionPermission::Discuss, $stage), 403);

        return response()->json(['data' => $people->candidates($stage)
            ->sortBy(fn (User $user) => $user->name(), SORT_NATURAL | SORT_FLAG_CASE)
            ->sortByDesc(fn (User $user) => $user->is($request->user()))
            ->values()
            ->map(fn (User $user) => new TaskPersonResource($user, $people, $stage))]);
    }

    /** @param Collection<int, EditorialTask> $tasks */
    private function load(Collection $tasks, Submission $submission): void
    {
        $tasks->load(['creator', 'starter', 'participants.user', 'headnote', 'latestReply', 'latestChange'])->loadCount('notes');
        $tasks->each->setRelation('submission', $submission);
    }
}
